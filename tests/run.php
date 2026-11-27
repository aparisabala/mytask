<?php
declare(strict_types=1);
// Run with: php tests/run.php   (uses a throwaway database)

$tmp = sys_get_temp_dir() . '/steady-test-' . getmypid() . '.sqlite';
@unlink($tmp);
putenv('STEADY_DB=' . $tmp);
require __DIR__ . '/../lib/app.php';
require __DIR__ . '/../lib/actions.php';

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
check('settings seeded', setting('start') === '2026-12' && (float)setting('rate') === 3.5);

echo "simulator\n";
$p = sim_params(); $base = base_incomes(); $rules = sim_rules();
$run = fn(string $sc, array $o = []) => simulate(array_merge($p, $o), $base, $sc, $rules);
$sum = fn(string $sc, array $o = []) => summarize(array_merge($p, $o), $run($sc, $o));
check('debt grows in month 1', $run('base')['rows'][1]['debt'] > $p['debt']);
$b = $sum('base');
check('base is debt-free within 24 months', $b['free'] !== null && $b['free'] <= 24, 'free=' . var_export($b['free'], true));
check('base matches the JS model (month 19)', $b['free'] === 19, 'free=' . var_export($b['free'], true));
check('strong <= base <= slow', ($sum('strong')['free'] ?? 99) <= $b['free'] && $b['free'] <= ($sum('cons')['free'] ?? 99));
check('negotiation lowers total interest', $sum('base', ['neg' => true])['interest'] < $sum('base', ['neg' => false])['interest']);
$rows = $run('base')['rows'];
$i = $b['free'];
check('payoff month pays exactly balance + interest', abs($rows[$i]['toDebt'] - ($rows[$i - 1]['debt'] + $rows[$i]['interest'])) < 1e-6);
check('zero debt means zero interest', $run('base', ['debt' => 0])['total_int'] == 0);

echo "calendar\n";
check('month 1 is Dec 2026', month_label(1) === 'Dec 2026');
check('month 2 is Jan 2027', month_label(2) === 'Jan 2027');
check('2027-01-15 is month 2', month_of_date('2027-01-15') === 2);
check('month 3 range', month_range(3) === ['2027-02-01', '2027-02-28']);

echo "loans\n";
check('no loans means unknown debt', total_debt() === null);
q("INSERT INTO loans(lender, principal, rate, opened) VALUES ('A', 10000, 3.5, '2026-12-01'), ('B', 7000, 2, '2026-12-01')");
check('total debt is sum of principals', total_debt('2026-12-31') == 17000.0);
q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (1, '2026-12-20', 'payment', 600, 350)");
check('payment reduces only principal', total_debt('2026-12-31') == 16750.0);
check('payment not counted before its date', total_debt('2026-12-19') == 17000.0);
q("INSERT INTO loan_moves(loan_id, d, kind, amount) VALUES (2, '2026-12-25', 'charge', 100)");
check('charge adds to balance', total_debt('2026-12-31') == 16850.0);
check('highest rate listed first', loans_with_balance('2026-12-31')[0]['lender'] === 'A');
$threw = false;
try { q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest) VALUES (1, '2026-12-21', 'payment', 100, 200)"); } catch (PDOException $e) { $threw = true; }
check('interest above payment is rejected', $threw);

echo "actuals\n";
q("INSERT INTO entries(d, kind, category, amount) VALUES ('2026-12-05', 'income', 'Temporary job', 500), ('2026-12-10', 'expense', 'Family', 350), ('2027-01-03', 'income', 'Freelance', 200)");
$a = month_actuals(1);
check('month income', $a['income'] == 500.0);
check('month net = income − costs − loan payments', abs($a['net'] - (500 - 350 - 600)) < 1e-9);
q("INSERT INTO entries(d, kind, category, amount) VALUES ('2026-11-20', 'income', 'Freelance', 50)");
check('entries before the start count in month 1', month_actuals(1)['income'] == 550.0);
check('next month separate', month_actuals(2)['income'] == 200.0);

echo "actions\n";
$_POST = ['action' => 'entry_add', 'cat' => 'income|Hacked', 'd' => '2026-12-01', 'amount' => '5'];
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

echo "chart\n";
$svg = svg_chart([['name' => 'X', 'color' => 'var(--accent)', 'type' => 'bar', 'data' => [1 => 100.0, 2 => null]]], 6);
check('chart renders svg with legend', str_contains($svg, '<svg') && str_contains($svg, 'legend'));

echo "\n$pass passed, $fail failed\n";
@unlink($tmp);
exit($fail ? 1 : 0);
