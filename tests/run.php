<?php
declare(strict_types=1);
// Run with: php tests/run.php   (uses a throwaway MySQL database, dropped at the end)

$testDb = 'steady_ground_test_' . getmypid();
putenv('STEADY_DB_NAME=' . $testDb);
require __DIR__ . '/../lib/app.php';
require __DIR__ . '/../lib/actions.php';
require __DIR__ . '/../lib/auth.php';
$_SESSION = [];
register_shutdown_function(fn() => db()->exec("DROP DATABASE IF EXISTS `$testDb`"));

$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "  ok   " : "  FAIL ") . $name . ($ok || $detail === '' ? '' : " — $detail") . "\n";
}

echo "seed\n";
check('36 months seeded', (int)val('SELECT COUNT(*) FROM months') === 36);
check('5 phases cover months 1–36', (int)val('SELECT SUM(to_m - from_m + 1) FROM phases') === 36);
check('every month has tasks', (int)val('SELECT COUNT(DISTINCT m) FROM tasks') === 36);
check('settings seeded', setting('start') === '2027-01' && setting('sim_debt') === null && setting('rate') === null);

echo "taka\n";
check('settings converted to taka once', setting('currency') === 'BDT' && (float)setting('allowance_threshold') == 1000 * USD_RATE_DEFAULT && (float)setting('family') == 350 * USD_RATE_DEFAULT);
check('lakh grouping', money(1234567.0) === '৳12,34,567' && money(999.0) === '৳999' && money(-45000.0) === '−৳45,000' && money(5.0, true) === '+৳5');
check('chart labels', money_short(250000) === '৳2.5L' && money_short(12000000) === '৳1.2Cr' && money_short(25000) === '৳25k');
check('no income planned means every target is zero', array_sum(base_incomes()['sure']) + array_sum(base_incomes()['future']) == 0 && planned_income(1) == 0.0);
check('plan text converted', fx('Save ~$430 and reach $5,000.') === 'Save ~৳52,500 and reach ৳6,10,000.' && fx('about $12k') === 'about ৳14,64,000');
set_setting('usd_rate', '100');
check('changing the rate updates plan text', fx('$5,000') === '৳5,00,000');
set_setting('usd_rate', (string)USD_RATE_DEFAULT);

echo "simulator\n";
check('no debts means the model starts at zero', sim_params()['debt'] == 0.0 && run_sim('base')[1]['total_int'] == 0);
// The rest checks the model itself, with the original plan's debt.
// The original plan's income curve, as fixed income, so the model's numbers stay comparable with the JS version.
$legacy = array_map(fn($x) => usd((float)$x['base_income']), seed_data()['months']);
$p = array_merge(sim_params(), ['debt' => 17000 * USD_RATE_DEFAULT, 'rate' => 3.5]); $base = ['sure' => $legacy, 'future' => array_fill(0, 36, 0.0)]; $rules = sim_rules();
$run = fn(string $sc, array $o = []) => simulate(array_merge($p, $o), $base, $sc, $rules);
$sum = fn(string $sc, array $o = []) => summarize(array_merge($p, $o), $run($sc, $o));
check('debt grows in month 1', $run('base')['rows'][1]['debt'] > $p['debt']);
$b = $sum('base');
check('base is debt-free within 24 months', $b['free'] !== null && $b['free'] <= 24, 'free=' . var_export($b['free'], true));
check('base matches the JS model (month 19)', $b['free'] === 19, 'free=' . var_export($b['free'], true));
check('strong <= base <= slow', ($sum('strong')['free'] ?? 99) <= $b['free'] && $b['free'] <= ($sum('cons')['free'] ?? 99));
check('a negotiated rate never raises interest', $sum('base', ['neg' => true, 'rate' => 1.0])['interest'] == $sum('base', ['neg' => false, 'rate' => 1.0])['interest']);
check('negotiation lowers total interest', $sum('base', ['neg' => true])['interest'] < $sum('base', ['neg' => false])['interest']);
$rows = $run('base')['rows'];
$i = $b['free'];
check('payoff month pays exactly balance + interest', abs($rows[$i]['toDebt'] - ($rows[$i - 1]['debt'] + $rows[$i]['interest'])) < 1e-6);
check('zero debt means zero interest', $run('base', ['debt' => 0])['total_int'] == 0);

$fut = ['sure' => array_fill(0, 36, 10000.0), 'future' => array_merge(array_fill(0, 5, 0.0), array_fill(0, 31, 50000.0))];
check('scenarios move future income only', income_for($fut, 'base', 6) == 60000.0 && income_for($fut, 'strong', 6) == 70000.0 && income_for($fut, 'cons', 6) == 10000.0 && income_for($fut, 'cons', 8) == 47500.0 && income_for($fut, 'cons', 3) == 10000.0);

echo "income plan
";
$add = function (array $f) { $_POST = $f + ['category' => 'Freelance', 'note' => '', 'to_month' => '']; return run_action('income_plan_add'); };
$add(['kind' => 'fixed', 'source' => 'Job', 'amount' => '40000', 'from_month' => '2027-01', 'to_month' => '2027-06']);
$add(['kind' => 'fixed', 'source' => 'Better job', 'amount' => '60000', 'from_month' => '2027-07']);
$add(['kind' => 'extra', 'source' => 'Bonus', 'amount' => '25000', 'from_month' => '2027-03', 'to_month' => '2027-12']);
$add(['kind' => 'future', 'source' => 'Contract', 'amount' => '30000', 'from_month' => '2027-10']);
$add(['kind' => 'fixed', 'source' => 'Old gig', 'amount' => '5000', 'from_month' => '2026-10', 'to_month' => '2027-02']);
$im = income_plan_months();
check('fixed income runs from..until', $im[1]['fixed'] == 45000.0 && $im[3]['fixed'] == 40000.0 && $im[6]['fixed'] == 40000.0 && $im[7]['fixed'] == 60000.0 && $im[36]['fixed'] == 60000.0);
check('extra income lands in one month only', $im[3]['extra'] == 25000.0 && $im[4]['extra'] == 0.0);
check('future income starts later and is counted', $im[9]['future'] == 0.0 && $im[10]['future'] == 30000.0 && $im[10]['total'] == 90000.0 && planned_income(10) == 90000.0);
check('model splits sure and future', base_incomes()['sure'][2] == 65000.0 && base_incomes()['future'][9] == 30000.0);
$threw = false; try { $add(['kind' => 'fixed', 'source' => 'X', 'amount' => '1', 'from_month' => '2027-05', 'to_month' => '2027-01']); } catch (InvalidArgumentException $e) { $threw = true; }
check('until before from is rejected', $threw);
$threw = false; try { $add(['kind' => 'weekly', 'source' => 'X', 'amount' => '1', 'from_month' => '2027-05']); } catch (InvalidArgumentException $e) { $threw = true; }
check('unknown income type is rejected', $threw);
$_POST = ['id' => (string)val("SELECT id FROM income_plan WHERE source = 'Bonus'")]; run_action('income_plan_delete');
check('removing a line updates the plan', income_plan_months()[3]['extra'] == 0.0);
q('DELETE FROM income_plan');

echo "calendar
";
check('month 1 is Jan 2027', month_label(1) === 'Jan 2027');
check('month 2 is Feb 2027', month_label(2) === 'Feb 2027');
check('2027-02-15 is month 2', month_of_date('2027-02-15') === 2);
check('month 3 range', month_range(3) === ['2027-03-01', '2027-03-31']);

echo "loans\n";
check('no loans means zero debt', total_debt() === 0.0);
q("INSERT INTO loans(lender, principal, rate, opened) VALUES ('A', 10000, 3.5, '2027-01-01'), ('B', 7000, 2, '2027-01-01')");
$pd = plan_debt();
check('model debt and rate come from the debt sheet', $pd['debt'] == 17000.0 && abs($pd['rate'] - (10000 * 3.5 + 7000 * 2) / 17000) < 1e-9 && sim_params()['debt'] == 17000.0);
check('total debt is sum of principals', total_debt('2027-01-31') == 17000.0);
q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (1, '2027-01-20', 'payment', 600, 350)");
check('payment reduces only principal', total_debt('2027-01-31') == 16750.0);
check('payment not counted before its date', total_debt('2027-01-19') == 17000.0);
q("INSERT INTO loan_moves(loan_id, d, kind, amount) VALUES (2, '2027-01-25', 'charge', 100)");
check('charge adds to balance', total_debt('2027-01-31') == 16850.0);
check('highest rate listed first', loans_with_balance('2027-01-31')[0]['lender'] === 'A');
$threw = false;
try { q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (1, '2027-01-21', 'payment', 100, 200)"); } catch (PDOException $e) { $threw = true; }
check('interest above payment is rejected', $threw);

echo "actuals\n";
q("INSERT INTO entries(d, kind, category, amount) VALUES ('2027-01-05', 'income', 'Temporary job', 500), ('2027-01-10', 'expense', 'Family', 350), ('2027-02-03', 'income', 'Freelance', 200)");
$a = month_actuals(1);
check('month income', $a['income'] == 500.0);
check('month net = income − costs − loan payments', abs($a['net'] - (500 - 350 - 600)) < 1e-9);
q("INSERT INTO entries(d, kind, category, amount) VALUES ('2026-11-20', 'income', 'Freelance', 50)");
check('entries before the start count in month 1', month_actuals(1)['income'] == 550.0);
check('next month separate', month_actuals(2)['income'] == 200.0);

echo "actions\n";
$_POST = ['action' => 'entry_add', 'cat' => 'income|Hacked', 'd' => '2027-01-01', 'amount' => '5'];
$threw = false; try { run_action('entry_add'); } catch (InvalidArgumentException $e) { $threw = true; }
check('unknown category rejected', $threw);
$_POST = ['cat' => 'income|SaaS', 'd' => '2026-02-30', 'amount' => '5'];
$threw = false; try { run_action('entry_add'); } catch (InvalidArgumentException $e) { $threw = true; }
check('invalid date rejected', $threw);
$_POST = ['id' => (string)val('SELECT MIN(id) FROM tasks'), 'done' => '1'];
run_action('task_toggle');
check('task toggles on', (int)val('SELECT done FROM tasks WHERE id = ?', [$_POST['id']]) === 1);
run_action('tasks_reset');
check('reset restores tasks with no ticks', (int)val('SELECT SUM(done) FROM tasks') === 0 && (int)val('SELECT COUNT(DISTINCT m) FROM tasks') === 36);

echo "debt sheet\n";
$moves = fn() => (int)val('SELECT COUNT(*) FROM loan_moves');
$before = $moves();
$_POST = ['d' => '2027-02-10', 'note' => 'batch', 'paid_1' => '500', 'int_1' => '', 'paid_2' => '200', 'int_2' => '50', 'add_2' => '30'];
check('sheet saves several records at once', run_action('sheet_save') === '3 records saved.' && $moves() === $before + 3);
$bal1 = 10000 - 250; // loan A after the January payment's 250 principal
check('blank interest uses the month interest', abs((float)val("SELECT interest FROM loan_moves WHERE loan_id = 1 AND d = '2027-02-10'") - round($bal1 * 0.035, 2)) < 1e-9);
$before = $moves();
$_POST = ['d' => '2027-02-11', 'paid_1' => '100', 'paid_2' => '10', 'int_2' => '20'];
$threw = false; try { run_action('sheet_save'); } catch (InvalidArgumentException $e) { $threw = true; }
check('bad row rejects the whole sheet', $threw && $moves() === $before);
$_POST = ['d' => '2027-02-11', 'paid_1' => '', 'paid_2' => ''];
$threw = false; try { run_action('sheet_save'); } catch (InvalidArgumentException $e) { $threw = true; }
check('empty sheet is rejected', $threw);
$_POST = ['d' => '2026-06-01', 'paid_1' => '100'];
$threw = false; try { run_action('sheet_save'); } catch (InvalidArgumentException $e) { $threw = true; }
check('payment before the debt started is rejected', $threw);
$s = debt_sheet(1);
check('sheet has 12 months', count($s['months']) === 12 && $s['months'][0] === 1);
check('sheet flows by month', $s['flow'][2][2]['paid'] == 200.0 && $s['flow'][2][2]['added'] == 30.0 && $s['flow'][1][1]['paid'] == 600.0);
check('future months have no balance', !isset($s['bal'][1][12]));

echo "unpaid interest adds up\n";
q("INSERT INTO loans(lender, principal, rate, opened, compounds) VALUES ('C', 10000, 5, '2026-01-01', 1), ('D', 10000, 5, '2026-01-01', 0)");
$c = (int)val("SELECT id FROM loans WHERE lender = 'C'");
$autos = fn() => all('SELECT d, amount FROM loan_moves WHERE loan_id = ? AND auto = 1 ORDER BY d', [$c]);
q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (?, '2026-02-10', 'payment', 300, 300)", [$c]);
check('three months charged', apply_interest(null, null, '2026-03-31') === 3);
$a = $autos();
check('unpaid interest compounds month by month', count($a) === 3 && $a[0]['amount'] == 500.0 && $a[1]['amount'] == 225.0 && $a[2]['amount'] == 536.25 && $a[2]['d'] === '2026-03-31');
check('balance includes added interest', abs(loan_balance($c, '2026-03-31') - 11261.25) < 1e-9);
check('loans without the option are untouched', (int)val("SELECT COUNT(*) FROM loan_moves m JOIN loans l ON l.id = m.loan_id WHERE l.lender = 'D'") === 0);
check('running again adds nothing', apply_interest(null, null, '2026-03-31') === 0 && count($autos()) === 3);
q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (?, '2026-02-20', 'payment', 225, 225)", [$c]);
apply_interest($c, '2026-02-20', '2026-03-31');
$a = $autos();
check('late payment recalculates that month and later', count($a) === 2 && $a[1]['d'] === '2026-03-31' && $a[1]['amount'] == 525.0);
$_POST = ['id' => (string)val('SELECT id FROM loan_moves WHERE loan_id = ? AND auto = 1 LIMIT 1', [$c])];
$threw = false; try { run_action('move_delete'); } catch (InvalidArgumentException $e) { $threw = true; }
check('automatic interest cannot be deleted by hand', $threw);
$_POST = ['id' => (string)$c, 'lender' => 'C', 'rate' => '5', 'relationship' => '', 'notes' => ''];
run_action('loan_update');
check('turning the option off removes automatic interest', count($autos()) === 0);
q('DELETE FROM loans WHERE id IN (?, ?)', [$c, $c + 1]);

echo "languages\n";
$zh = languages()[0] ?? null;
check('Chinese added once, on the plan timeline', $zh && $zh['name'] === 'Chinese (Mandarin)' && $zh['start'] === '2027-01' && count(languages()) === 1);
$st = lang_stages((int)$zh['id']);
check('Chinese stages cover 36 months', count($st) === 6 && (int)$st[0]['from_m'] === 1 && (int)end($st)['to_m'] === 36);
check('every month has Chinese tasks', (int)val('SELECT COUNT(DISTINCT m) FROM lang_tasks WHERE lang_id = ?', [$zh['id']]) === 36);
check('word target rises within a stage', lang_word_target($st, 2) === 50 && lang_word_target($st, 6) === 150 && lang_word_target($st, 4) === 100);
check('language months', lang_month_of($zh, '2027-03-15') === 3 && lang_month_label($zh, 13) === 'Jan 2028');
$_POST = ['lang_id' => (string)$zh['id'], 'd' => today(), 'minutes' => '25', 'words' => '8', 'skill' => 'Vocabulary', 'note' => ''];
run_action('study_add');
$_POST = ['lang_id' => (string)$zh['id'], 'd' => date('Y-m-d', strtotime('-1 day')), 'minutes' => '30', 'words' => '', 'skill' => 'Nope', 'note' => ''];
run_action('study_add');
$pg = lang_progress($zh);
check('study log totals and streak', $pg['total'] === 55 && $pg['words'] === 8 && $pg['streak'] === 2);
check('unknown study type is stored blank', val('SELECT skill FROM study_log WHERE minutes = 30') === '');
$_POST = ['template' => 'generic', 'name' => 'Arabic', 'start' => '2027-06', 'daily_min' => '15'];
run_action('lang_add');
$ar = languages()[1];
check('another language gets the general timeline', $ar['name'] === 'Arabic' && count(lang_stages((int)$ar['id'])) === 4 && (int)val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ?', [$ar['id']]) === 108);
check('a language not started yet has no verdict', lang_status($ar)[0] === 'none');
$_POST = ['id' => (string)$ar['id']];
run_action('lang_delete');
check('deleting a language removes its tasks and log', count(languages()) === 1 && (int)val('SELECT COUNT(*) FROM lang_tasks WHERE lang_id = ?', [$ar['id']]) === 0);

echo "sign-in\n";
$throws = function (callable $f): bool { try { $f(); } catch (InvalidArgumentException $e) { return true; } return false; };
check('no users at first', user_count() === 0);
$uid = create_user('Paris', 'Me@Example.com', 'correct horse');
check('account created, email lowercased, password hashed', user_count() === 1 && val('SELECT email FROM users') === 'me@example.com' && val('SELECT password_hash FROM users') !== 'correct horse');
check('short password rejected', $throws(fn() => create_user('A', 'a@example.com', 'short')));
check('bad email rejected', $throws(fn() => create_user('A', 'not-an-email', 'long enough pw')));
check('duplicate email rejected', $throws(fn() => create_user('B', 'me@example.com', 'long enough pw')));
check('right password signs in (any email case)', (int)attempt_login('ME@example.com', 'correct horse', '10.0.0.1')['id'] === $uid);
check('wrong password refused', $throws(fn() => attempt_login('me@example.com', 'wrong', '10.0.0.1')));
check('unknown email refused the same way', $throws(fn() => attempt_login('nobody@example.com', 'correct horse', '10.0.0.1')));
for ($i = 0; $i < 3; $i++) $throws(fn() => attempt_login('me@example.com', 'wrong', '10.0.0.1'));
check('locked after 5 wrong tries', login_locked_minutes('10.0.0.1') > 0 && $throws(fn() => attempt_login('me@example.com', 'correct horse', '10.0.0.1')));
check('lock is per address', (int)attempt_login('me@example.com', 'correct horse', '10.0.0.2')['id'] === $uid);
$_SESSION = ['uid' => $uid, 'seen' => time()];
check('signed-in user found', current_user()['email'] === 'me@example.com');
$_POST = ['current' => 'wrong', 'new' => 'new password 1', 'new2' => 'new password 1'];
check('password change needs the current password', $throws(fn() => run_action('password_change')));
$_POST = ['current' => 'correct horse', 'new' => 'new password 1', 'new2' => 'new password 1'];
run_action('password_change');
check('password changed', (int)attempt_login('me@example.com', 'new password 1', '10.0.0.3')['id'] === $uid);
$_POST = ['name' => 'Friend', 'email' => 'friend@example.com', 'password' => 'friend password'];
run_action('user_add');
$_POST = ['id' => (string)$uid];
check('can’t remove yourself', $throws(fn() => run_action('user_delete')));
$_POST = ['id' => (string)val("SELECT id FROM users WHERE email = 'friend@example.com'")];
run_action('user_delete');
check('other account removed', user_count() === 1);
$_SESSION = ['uid' => $uid, 'seen' => time() - (SESSION_IDLE_DAYS + 1) * 86400];
check('idle session ends', current_user() === null);
$_SESSION = [];

echo "payment dates\n";
$occ = fn(array $p, string $a, string $b) => pay_occurrences($p + ['repeat_kind' => 'monthly'], $a, $b);
check('monthly on the 31st uses the last day of short months', $occ(['due' => '2027-01-31'], '2027-01-01', '2027-04-30') === ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30']);
check('yearly and once', pay_occurrences(['due' => '2026-12-15', 'repeat_kind' => 'yearly'], '2026-01-01', '2028-12-31') === ['2026-12-15', '2027-12-15', '2028-12-15']
    && pay_occurrences(['due' => '2027-03-01', 'repeat_kind' => 'once'], '2027-01-01', '2027-12-31') === ['2027-03-01']);
$_POST = ['title' => 'Rent', 'amount' => '15000', 'due' => '2027-01-05', 'repeat_kind' => 'monthly', 'remind_days' => '10', 'note' => ''];
run_action('payment_add');
$_POST = ['title' => 'Fee', 'amount' => '', 'due' => '2027-01-20', 'repeat_kind' => 'once', 'remind_days' => '3', 'note' => '', 'loan_id' => '999'];
run_action('payment_add');
check('payment with no amount and an unknown debt is saved safely', val("SELECT amount FROM payments WHERE title = 'Fee'") === null && val("SELECT loan_id FROM payments WHERE title = 'Fee'") === null);
$due = fn(string $day) => array_map(fn($o) => $o['payment']['title'] . ' ' . $o['due'], reminders_due($day));
check('nothing to remind 11 days before', $due('2026-12-25') === []);
check('reminder exactly 10 days before', $due('2026-12-26') === ['Rent 2027-01-05']);
check('each payment uses its own reminder days', $due('2027-01-16') === [] && $due('2027-01-17') === ['Fee 2027-01-20']);
$rentId = (int)val("SELECT id FROM payments WHERE title = 'Rent'");
$_POST = ['id' => (string)$rentId, 'due' => '2027-01-05'];
run_action('payment_paid');
check('paid due dates need no reminder and are not open', $due('2026-12-30') === [] && !array_filter(pay_open(10, '2027-01-01'), fn($o) => $o['due'] === '2027-01-05'));
check('unpaid past dates show as late', ($l = array_values(array_filter(pay_open(0, '2027-01-25'), fn($o) => $o['payment']['title'] === 'Fee'))) && $l[0]['days'] === -5);
$_POST = ['id' => (string)$rentId, 'due' => '2027-01-05', 'undo' => '1'];
run_action('payment_paid');
check('undo marks it unpaid again', count(array_filter(pay_open(10, '2027-01-01'), fn($o) => $o['due'] === '2027-01-05')) === 1);
[$subj, $body] = reminder_email(reminders_due('2026-12-26'));
check('email names the payment, amount and date', str_contains($subj, 'Rent') && str_contains($body, '৳15,000') && str_contains($body, 'Tue 5 Jan 2027') && str_contains($body, 'in 10 days'));

// Sending, against a local fake mail server.
$port = 20000 + getmypid() % 20000; $mailbox = sys_get_temp_dir() . "/sg-mail-$port.txt";
$srv = proc_open([PHP_BINARY, __DIR__ . '/fake-smtp.php', (string)$port, $mailbox], [], $pipes);
usleep(400000);
check('not ready without settings', !smtp_ready());
$_POST = ['smtp_host' => '127.0.0.1', 'smtp_port' => (string)$port, 'smtp_secure' => 'none', 'smtp_user' => 'me', 'smtp_pass' => 'secret', 'smtp_from' => 'app@example.com', 'remind_to' => 'me@example.com'];
run_action('smtp_save');
check('ready after saving settings', smtp_ready());
$_POST = ['smtp_host' => '127.0.0.1', 'smtp_port' => (string)$port, 'smtp_secure' => 'none', 'smtp_user' => 'me', 'smtp_pass' => '', 'smtp_from' => 'app@example.com', 'remind_to' => 'me@example.com'];
run_action('smtp_save');
check('blank password keeps the saved one', setting('smtp_pass') === 'secret');
check('reminders sent once', send_due_reminders('2026-12-26') === 1 && send_due_reminders('2026-12-27') === 0);
run_action('smtp_test');
set_setting('smtp_pass', 'bad');
check('bad mail password gives a clear error', $throws(fn() => run_action('smtp_test')));
set_setting('smtp_pass', 'secret');
usleep(300000);
$msgs = array_map(fn($l) => json_decode($l, true), array_filter(explode("\n", (string)file_get_contents($mailbox))));
$m0 = $msgs[0] ?? ['data' => '', 'auth' => [], 'to' => []];
$text = base64_decode(preg_replace('/^.*?\r?\n\r?\n/s', '', $m0['data']));
check('server got the reminder with login and recipient', count($msgs) >= 2 && $m0['auth'] === ['me', 'secret'] && $m0['to'] === ['RCPT TO:<me@example.com>'] && str_contains($text, 'Rent') && str_contains($text, '৳15,000'));
check('subject is encoded for any language', str_contains($m0['data'], 'Subject: =?UTF-8?B?'));
proc_terminate($srv); @unlink($mailbox);
check('backup leaves out the mail password', (function () { $h = fopen('php://memory', 'w+'); sql_dump($h); rewind($h); $d = stream_get_contents($h); return str_contains($d, 'smtp_host') && !str_contains($d, 'smtp_pass') && !str_contains($d, 'secret'); })());
q('DELETE FROM payments');

echo "balances\n";
$_POST = ['name' => 'BRAC Bank', 'kind' => 'bank', 'amount' => '50000', 'd' => '2027-01-01']; run_action('account_add');
$_POST = ['name' => 'bKash', 'kind' => 'mobile', 'amount' => '', 'd' => '2027-01-01']; run_action('account_add');
$brac = (int)val("SELECT id FROM accounts WHERE name = 'BRAC Bank'"); $bk = (int)val("SELECT id FROM accounts WHERE name = 'bKash'");
$bal = fn(string $d) => array_column(accounts_with_balance($d), 'balance', 'name');
check('starting balance, and none means zero', $bal('2027-01-01') === ['BRAC Bank' => 50000.0, 'bKash' => 0.0]);
$_POST = ['d' => '2027-01-05', 'cat' => 'income|Freelance', 'amount' => '20000', 'note' => '', 'account_id' => (string)$bk]; run_action('entry_add');
$_POST = ['d' => '2027-01-06', 'cat' => 'expense|Family', 'amount' => '3000', 'note' => '', 'account_id' => (string)$bk]; run_action('entry_add');
$_POST = ['d' => '2027-01-06', 'cat' => 'expense|Family', 'amount' => '999', 'note' => '', 'account_id' => '']; run_action('entry_add');
$_POST = ['d' => '2027-01-07', 'from_id' => (string)$bk, 'to_id' => (string)$brac, 'amount' => '10000', 'note' => '']; run_action('transfer_add');
$_POST = ['d' => '2027-01-08', 'note' => '', 'account_id' => (string)$brac, 'paid_1' => '5000', 'int_1' => '1000']; run_action('sheet_save');
$b = $bal('2027-01-31');
check('income, costs, transfers and debt payments move balances', $b['bKash'] == 7000.0 && $b['BRAC Bank'] == 55000.0, json_encode($b));
check('entries without an account change nothing', total_balance('2027-01-31') == 62000.0);
check('balances on an earlier date', $bal('2027-01-05')['bKash'] == 20000.0);
$_POST = ['id' => (string)$bk, 'd' => '2027-01-10', 'amount' => '6500', 'note' => '']; run_action('account_set');
$_POST = ['d' => '2027-01-10', 'cat' => 'expense|Personal', 'amount' => '100', 'note' => '', 'account_id' => (string)$bk]; run_action('entry_add');
$_POST = ['d' => '2027-01-11', 'cat' => 'expense|Personal', 'amount' => '500', 'note' => '', 'account_id' => (string)$bk]; run_action('entry_add');
check('setting a balance resets it; same-day records are inside it, later ones count', $bal('2027-01-31')['bKash'] == 6000.0);
check('transfer to the same account is rejected', $throws(function () use ($bk) { $_POST = ['d' => '2027-01-12', 'from_id' => (string)$bk, 'to_id' => (string)$bk, 'amount' => '1', 'note' => '']; run_action('transfer_add'); }));
check('unknown account is rejected', $throws(function () { $_POST = ['d' => '2027-01-12', 'cat' => 'income|Freelance', 'amount' => '1', 'note' => '', 'account_id' => '99999']; run_action('entry_add'); }));
check('activity lists every movement', count(account_activity($bk)) === 6);
$_POST = ['id' => (string)$bk]; run_action('account_delete');
check('removing an account keeps its entries', (int)val('SELECT COUNT(*) FROM entries WHERE amount IN (20000, 3000)') === 2 && val('SELECT account_id FROM entries WHERE amount = 20000') === null);
q('DELETE FROM accounts'); q('DELETE FROM entries WHERE d >= ?', ['2027-01-05']); q('DELETE FROM loan_moves WHERE d = ?', ['2027-01-08']);

echo "money you lent\n";
check('months between dates', months_between('2027-01-10', '2027-04-10') == 3.0 && months_between('2027-01-10', '2027-01-25') == 0.5 && months_between('2027-03-01', '2027-01-01') == 0.0);
$_POST = ['borrower' => 'Karim', 'amount' => '100000', 'rate' => '2', 'lent_on' => '2027-01-10', 'due' => '2027-07-10', 'note' => '', 'account_id' => '']; run_action('lend_add');
$k = lendings(true)[0];
check('simple interest to the return date', $k['expected'] == 112000.0);
check('expected return counts as uncertain income in its month', lend_returns_by_month()[7] == 112000.0 && base_incomes()['future'][6] == 112000.0 && base_incomes()['sure'][6] == 0.0);
$debtFree = function () { $p = array_merge(sim_params(), ['debt' => 300000.0, 'rate' => 3.0, 'family' => 0.0, 'personal' => 0.0]);
    $base = base_incomes(); $base['sure'] = array_fill(0, 36, 20000.0);
    return summarize($p, simulate($p, $base, 'base', sim_rules()))['free']; };
$with = $debtFree();
$_POST = ['id' => (string)$k['id'], 'due' => '2028-07-10']; run_action('lend_due');
check('a later return date moves the debt-free date later', $debtFree() > $with && lend_returns_by_month()[19] > 112000.0);
$_POST = ['id' => (string)$k['id'], 'due' => '2026-01-01'];
check('return date before lending is rejected', $throws(fn() => run_action('lend_due')));
$_POST = ['id' => (string)$k['id'], 'd' => '2027-08-01', 'amount' => '110000', 'account_id' => '']; run_action('lend_returned');
check('returned: off the plan, into income', lendings(true) === [] && array_sum(lend_returns_by_month()) == 0.0
    && (float)val("SELECT amount FROM entries WHERE category = 'Money returned to me'") == 110000.0);
$_POST = ['id' => (string)$k['id'], 'd' => '2027-08-02', 'amount' => '1', 'account_id' => ''];
check('can’t mark returned twice', $throws(fn() => run_action('lend_returned')));
q('DELETE FROM lendings'); q("DELETE FROM entries WHERE category = 'Money returned to me'");

echo "chart\n";
$svg = svg_chart([['name' => 'X', 'color' => 'var(--accent)', 'type' => 'bar', 'data' => [1 => 100.0, 2 => null]]], 6);
check('chart renders svg with legend', str_contains($svg, '<svg') && str_contains($svg, 'legend'));

echo "\n$pass passed, $fail failed\n";

exit($fail ? 1 : 0);
