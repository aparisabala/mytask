<?php

namespace App\Services\Site;

use App\Models\User;
use App\Support\Site\Owner;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Sends the site's plain-text emails (payment reminders) through the mail server set in .env
 * (MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS; see config/mail.php).
 * Each user only chooses whether they want reminders (setting reminders_on, default yes) and where they go
 * (setting remind_to, default their account's email).
 */
class Mailer
{
    /** Whether the site can send email at all: a real mailer and a From address in .env. */
    public static function siteReady(): bool
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array', ''], true) || ! filter_var((string) config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return $mailer !== 'smtp' || (string) config('mail.mailers.smtp.host') !== '';
    }

    /** This user's choices: reminders on or off, and the address they go to. */
    public static function config(): array
    {
        $to = (string) setting('remind_to', '');
        if ($to === '') {
            $to = (string) (User::find(Owner::id())?->email ?? '');
        }

        return ['on' => setting('reminders_on', '1') === '1', 'to' => $to, 'from' => (string) config('mail.from.address')];
    }

    /** Reminders will be sent: the site can send email, and this user wants them at a valid address. */
    public static function ready(): bool
    {
        $c = self::config();

        return self::siteReady() && $c['on'] && filter_var($c['to'], FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Sends one plain-text email. Throws RuntimeException with the mail server's reply on failure. */
    public static function send(string $to, string $subject, string $body): void
    {
        if (! self::siteReady()) {
            throw new RuntimeException('Email isn’t set up on this site yet. The site admin sets the mail server in the .env file.');
        }
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Not a valid email address: $to");
        }
        try {
            Mail::raw($body, function (Message $m) use ($to, $subject) {
                $m->from((string) config('mail.from.address'), 'Steady Ground')->to($to)->subject($subject);
            });
        } catch (TransportExceptionInterface $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'authenticate') !== false) {
                throw new RuntimeException('The site’s mail server refused the sign-in (MAIL_USERNAME / MAIL_PASSWORD in .env). Mail server said: '.$msg, 0, $e);
            }
            if (stripos($msg, 'Connection could not be established') !== false) {
                throw new RuntimeException('Could not reach the site’s mail server ('.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port')."): $msg", 0, $e);
            }
            throw new RuntimeException('Mail server said: '.$msg, 0, $e);
        }
    }
}
