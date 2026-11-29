<?php

namespace Tests\Feature\Site;

use App\Services\Site\Backup;
use App\Services\Site\Mailer;
use App\Services\Site\Payments;
use Tests\SiteTestCase;

/** Payment dates, reminder emails (sent to a local fake mail server), and the data download. */
class PaymentsTest extends SiteTestCase
{
    public function test_payment_dates_and_reminders(): void
    {
        $this->signIn();
        $occ = fn (array $p, string $a, string $b) => Payments::occurrences($p + ['repeat_kind' => 'monthly'], $a, $b);
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], $occ(['due' => '2027-01-31'], '2027-01-01', '2027-04-30'), 'monthly on the 31st uses the last day of short months');
        $this->assertSame(['2026-12-15', '2027-12-15', '2028-12-15'], Payments::occurrences(['due' => '2026-12-15', 'repeat_kind' => 'yearly'], '2026-01-01', '2028-12-31'), 'yearly');
        $this->assertSame(['2027-03-01'], Payments::occurrences(['due' => '2027-03-01', 'repeat_kind' => 'once'], '2027-01-01', '2027-12-31'), 'once');

        $this->act('money.payment.store', ['title' => 'Rent', 'amount' => '15000', 'due' => '2027-01-05', 'repeat_kind' => 'monthly', 'remind_days' => '10', 'note' => '']);
        $this->act('money.payment.store', ['title' => 'Fee', 'amount' => '', 'due' => '2027-01-20', 'repeat_kind' => 'once', 'remind_days' => '3', 'note' => '', 'loan_id' => '999']);
        $this->assertTrue($this->val("SELECT amount FROM payments WHERE title = 'Fee'") === null && $this->val("SELECT loan_id FROM payments WHERE title = 'Fee'") === null, 'payment with no amount and an unknown debt is saved safely');
        $due = fn (string $day) => array_map(fn ($o) => $o['payment']['title'].' '.$o['due'], Payments::remindersDue($day));
        $this->assertSame([], $due('2026-12-25'), 'nothing to remind 11 days before');
        $this->assertSame(['Rent 2027-01-05'], $due('2026-12-26'), 'reminder exactly 10 days before');
        $this->assertTrue($due('2027-01-16') === [] && $due('2027-01-17') === ['Fee 2027-01-20'], 'each payment uses its own reminder days');
        $rentId = (int) $this->val("SELECT id FROM payments WHERE title = 'Rent'");
        $this->act('money.payment.paid', ['id' => (string) $rentId, 'due' => '2027-01-05']);
        $this->assertTrue($due('2026-12-30') === [] && ! array_filter(Payments::open(10, '2027-01-01'), fn ($o) => $o['due'] === '2027-01-05'), 'paid due dates need no reminder and are not open');
        $l = array_values(array_filter(Payments::open(0, '2027-01-25'), fn ($o) => $o['payment']['title'] === 'Fee'));
        $this->assertSame(-5, $l[0]['days'] ?? null, 'unpaid past dates show as late');
        $this->act('money.payment.paid', ['id' => (string) $rentId, 'due' => '2027-01-05', 'undo' => '1']);
        $this->assertCount(1, array_filter(Payments::open(10, '2027-01-01'), fn ($o) => $o['due'] === '2027-01-05'), 'undo marks it unpaid again');
        [$subj, $body] = Payments::reminderEmail(Payments::remindersDue('2026-12-26'));
        $this->assertTrue(str_contains($subj, 'Rent') && str_contains($body, '৳15,000') && str_contains($body, 'Tue 5 Jan 2027') && str_contains($body, 'in 10 days'), 'email names the payment, amount and date');

        // Sending, against a local fake mail server.
        $port = 20000 + getmypid() % 20000;
        $mailbox = sys_get_temp_dir()."/sg-mail-$port.txt";
        $srv = proc_open([PHP_BINARY, base_path('tests/Support/fake-smtp.php'), (string) $port, $mailbox], [], $pipes);
        usleep(400000);
        // The site's mail server, as .env would set it (MAIL_MAILER=smtp, MAIL_HOST, ...).
        $siteMail = function (string $password) use ($port) {
            config(['mail.default' => 'smtp', 'mail.from.address' => 'app@example.com', 'mail.mailers.smtp' => [
                'transport' => 'smtp', 'scheme' => 'smtp', 'host' => '127.0.0.1', 'port' => $port, 'username' => 'me', 'password' => $password, 'timeout' => 5,
            ]]);
            app('mail.manager')->purge('smtp');
        };
        try {
            $this->assertFalse(Mailer::siteReady() || Mailer::ready(), 'not ready while the site has no mail server');
            $siteMail('secret');
            $this->assertTrue(Mailer::ready() && Mailer::config()['to'] === 'tester@example.com', 'then on by default, to the account’s email');
            $this->assertSame('Saved. Reminders go to me@example.com.', $this->act('settings.email.update', ['reminders_on' => '1', 'remind_to' => 'me@example.com'])[0]);
            $this->assertTrue($this->refused('settings.email.update', ['reminders_on' => '1', 'remind_to' => 'not an email']), 'bad address refused');
            $this->assertTrue(Payments::sendDueReminders('2026-12-26') === 1 && Payments::sendDueReminders('2026-12-27') === 0, 'reminders sent once');
            $this->assertSame('ok', $this->act('settings.email.test', [])[1], 'test email sent');
            $siteMail('bad');
            $err = $this->act('settings.email.test', []);
            $this->assertTrue($err[1] === 'err' && str_contains($err[0], 'refused the sign-in'), 'a wrong mail password in .env gives a clear error');
            $siteMail('secret');
            usleep(300000);
            $msgs = array_map(fn ($l) => json_decode($l, true), array_filter(explode("\n", (string) file_get_contents($mailbox))));
            $m0 = $msgs[0] ?? ['data' => '', 'auth' => [], 'to' => []];
            $text = quoted_printable_decode(preg_replace('/^.*?\r?\n\r?\n/s', '', $m0['data']));
            // one connection can carry several emails (the reminder, then the test email)
            $this->assertTrue(count($msgs) >= 2 && $m0['auth'] === ['me', 'secret'] && array_values(array_unique($m0['to'])) === ['RCPT TO:<me@example.com>'], 'server got the reminder with login and recipient');
            $this->assertTrue(str_contains($text, 'Rent') && str_contains($text, '৳15,000'), 'the reminder text arrives intact');
            $this->assertStringContainsString('Payment reminder: Rent due 5 Jan', $m0['data']);

            $this->assertSame('Saved. You won’t get reminder emails.', $this->act('settings.email.update', ['remind_to' => ''])[0]);
            $this->assertFalse(Mailer::ready(), 'reminders can be turned off');
        } finally {
            proc_terminate($srv);
            @unlink($mailbox);
        }

        $h = fopen('php://memory', 'w+');
        Backup::dump($h);
        rewind($h);
        $d = stream_get_contents($h);
        $this->assertTrue(str_contains($d, 'reminders_on') && ! str_contains($d, 'secret'), 'data download has your reminder choices, and no mail password');
    }
}
