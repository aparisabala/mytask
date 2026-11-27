<?php
declare(strict_types=1);

/* All POST handlers. Every handler validates input, writes, sets a flash message, then redirects back. */

function in_str(string $k, int $max = 300, bool $required = false): string
{
    $v = trim((string)($_POST[$k] ?? ''));
    if ($required && $v === '') throw new InvalidArgumentException("Please fill in “{$k}”.");
    return mb_substr($v, 0, $max);
}
function in_num(string $k, ?float $min = null, ?float $max = null, bool $required = true): ?float
{
    $raw = trim((string)($_POST[$k] ?? ''));
    if ($raw === '') { if ($required) throw new InvalidArgumentException("Please enter a number for “{$k}”."); return null; }
    if (!is_numeric($raw)) throw new InvalidArgumentException("“{$k}” must be a number.");
    $v = (float)$raw;
    if ($min !== null && $v < $min) throw new InvalidArgumentException("“{$k}” must be at least $min.");
    if ($max !== null && $v > $max) throw new InvalidArgumentException("“{$k}” must be at most $max.");
    return $v;
}
function in_id(string $k = 'id'): int
{
    $v = filter_var($_POST[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($v === false) throw new InvalidArgumentException('Missing record id.');
    return $v;
}
function in_date(string $k = 'd'): string
{
    $v = (string)($_POST[$k] ?? '');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) throw new InvalidArgumentException('Please enter a valid date.');
    return $v;
}

function handle_post(): void
{
    $back = (string)($_POST['back'] ?? '?');
    if (!str_starts_with($back, '?')) $back = '?';
    try {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) throw new InvalidArgumentException('The form expired. Please try again.');
        $msg = run_action((string)($_POST['action'] ?? ''));
        if ($msg !== '') flash($msg);
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        flash('Could not save: ' . $e->getMessage(), 'err');
    }
    header('Location: ' . $back, true, 303);
}

function run_action(string $action): string
{
    switch ($action) {
        // ---- plan ----
        case 'task_toggle':
            $done = isset($_POST['done']) ? 1 : 0;
            q('UPDATE tasks SET done = ?, done_at = CASE WHEN ? = 1 THEN ? ELSE NULL END WHERE id = ?', [$done, $done, date('c'), in_id()]);
            return '';
        case 'task_add':
            $m = (int)in_num('m', 1, 36);
            $sort = (int)val('SELECT COALESCE(MAX(sort), -1) + 1 FROM tasks WHERE m = ?', [$m]);
            q('INSERT INTO tasks(m, sort, text) VALUES (?, ?, ?)', [$m, $sort, in_str('text', 300, true)]);
            return 'Task added.';
        case 'task_edit':
            q('UPDATE tasks SET text = ? WHERE id = ?', [in_str('text', 300, true), in_id()]);
            return 'Task updated.';
        case 'task_delete':
            q('DELETE FROM tasks WHERE id = ?', [in_id()]);
            return 'Task deleted.';
        case 'review_save':
            $m = (int)in_num('m', 1, 36);
            $mood = in_num('mood', 1, 5, false);
            q('INSERT INTO reviews(m, note, mood, updated_at) VALUES (?, ?, ?, ?)
               ON CONFLICT(m) DO UPDATE SET note = excluded.note, mood = excluded.mood, updated_at = excluded.updated_at',
                [$m, in_str('note', 4000), $mood === null ? null : (int)$mood, date('c')]);
            return 'Review saved.';

        // ---- money ----
        case 'entry_add':
            [$kind, $cat] = array_pad(explode('|', (string)($_POST['cat'] ?? ''), 2), 2, '');
            $cats = $kind === 'income' ? INCOME_CATS : ($kind === 'expense' ? EXPENSE_CATS : []);
            if (!in_array($cat, $cats, true)) throw new InvalidArgumentException('Choose a type from the list.');
            q('INSERT INTO entries(d, kind, category, amount, note) VALUES (?, ?, ?, ?, ?)',
                [in_date(), $kind, $cat, in_num('amount', 0.01), in_str('note', 200)]);
            return ($kind === 'income' ? 'Income' : 'Expense') . ' added.';
        case 'entry_delete':
            q('DELETE FROM entries WHERE id = ?', [in_id()]);
            return 'Entry deleted.';

        // ---- loans ----
        case 'loan_add':
            q('INSERT INTO loans(lender, principal, rate, opened, relationship, notes) VALUES (?, ?, ?, ?, ?, ?)',
                [in_str('lender', 100, true), in_num('principal', 0), in_num('rate', 0, 100), in_date('opened'), in_str('relationship', 100), in_str('notes', 1000)]);
            return 'Loan added.';
        case 'loan_update':
            q('UPDATE loans SET lender = ?, rate = ?, relationship = ?, notes = ? WHERE id = ?',
                [in_str('lender', 100, true), in_num('rate', 0, 100), in_str('relationship', 100), in_str('notes', 1000), in_id()]);
            return 'Loan updated.';
        case 'loan_delete':
            q('DELETE FROM loans WHERE id = ?', [in_id()]);
            return 'Loan and its history deleted.';
        case 'move_add':
            $kind = ($_POST['kind'] ?? '') === 'charge' ? 'charge' : 'payment';
            $amount = in_num('amount', 0.01);
            $interest = $kind === 'payment' ? (in_num('interest', 0, null, false) ?? 0.0) : 0.0;
            if ($interest > $amount) throw new InvalidArgumentException('The interest part cannot be more than the payment.');
            q('INSERT INTO loan_moves(loan_id, d, kind, amount, interest, note) VALUES (?, ?, ?, ?, ?, ?)',
                [in_id('loan_id'), in_date(), $kind, $amount, $interest, in_str('note', 200)]);
            return $kind === 'payment' ? 'Payment recorded.' : 'Added to the loan balance.';
        case 'move_delete':
            q('DELETE FROM loan_moves WHERE id = ?', [in_id()]);
            return 'Record deleted.';

        // ---- jobs ----
        case 'job_add':
            $status = (string)($_POST['status'] ?? 'applied');
            if (!isset(JOB_STATUSES[$status])) $status = 'applied';
            q('INSERT INTO jobs(d, company, role, channel, status, rate, next_step) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [in_date(), in_str('company', 120, true), in_str('role', 120), in_str('channel', 60), $status, in_num('rate', 0, null, false), in_str('next_step', 200)]);
            return 'Application added.';
        case 'job_status':
            $status = (string)($_POST['status'] ?? '');
            if (!isset(JOB_STATUSES[$status])) throw new InvalidArgumentException('Unknown status.');
            q('UPDATE jobs SET status = ? WHERE id = ?', [$status, in_id()]);
            return '';
        case 'job_delete':
            q('DELETE FROM jobs WHERE id = ?', [in_id()]);
            return 'Application deleted.';

        // ---- simulator & settings ----
        case 'sim_save':
            set_setting('sim_debt', (string)in_num('sim_debt', 0));
            set_setting('rate', (string)in_num('rate', 0, 100));
            set_setting('family', (string)in_num('family', 0));
            set_setting('personal', (string)in_num('personal', 0));
            set_setting('negotiate', isset($_POST['negotiate']) ? '1' : '0');
            set_setting('rate2', (string)in_num('rate2', 0, 100));
            set_setting('neg_month', (string)(int)in_num('neg_month', 1, 36));
            $sc = (string)($_POST['scenario'] ?? 'base');
            set_setting('scenario', isset(SCENARIOS[$sc]) ? $sc : 'base');
            return 'Simulator updated.';
        case 'sim_from_loans':
            $loans = loans_with_balance();
            $total = 0.0; $weighted = 0.0;
            foreach ($loans as $l) { $b = max(0, (float)$l['balance']); $total += $b; $weighted += $b * $l['rate']; }
            if ($total <= 0) throw new InvalidArgumentException('Add your loans first, on the Loans page.');
            set_setting('sim_debt', (string)round($total, 2));
            set_setting('rate', (string)round($weighted / $total, 2));
            return 'Simulator now uses your real loan balance and average rate.';
        case 'settings_save':
            $start = (string)($_POST['start'] ?? '');
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $start)) throw new InvalidArgumentException('Choose a start month.');
            set_setting('start', $start);
            set_setting('buffer_share', (string)(in_num('buffer_share', 0, 100) / 100));
            set_setting('allowance_share', (string)(in_num('allowance_share', 0, 100) / 100));
            set_setting('allowance_threshold', (string)in_num('allowance_threshold', 0));
            return 'Settings saved.';
        case 'tasks_reset':
            db()->beginTransaction();
            q('DELETE FROM tasks');
            seed_tasks(db(), seed_data());
            db()->commit();
            return 'All tasks restored to the original plan. Ticks were cleared.';
    }
    throw new InvalidArgumentException('Unknown action.');
}

/* ---------- downloads ---------- */

function export_csv(string $what): void
{
    $sets = [
        'entries' => ['SELECT d AS date, kind, category, amount, note FROM entries ORDER BY d, id', 'income-expenses'],
        'loans' => ['SELECT l.lender, m.d AS date, m.kind, m.amount, m.interest, m.amount - m.interest AS principal, m.note FROM loan_moves m JOIN loans l ON l.id = m.loan_id ORDER BY m.d, m.id', 'loan-payments'],
        'jobs' => ['SELECT d AS date, company, role, channel, status, rate, next_step FROM jobs ORDER BY d, id', 'applications'],
        'tasks' => ['SELECT m AS month, text AS task, CASE done WHEN 1 THEN \'yes\' ELSE \'no\' END AS done, done_at FROM tasks ORDER BY m, sort, id', 'tasks'],
    ];
    if (!isset($sets[$what])) { http_response_code(404); echo 'Unknown export.'; return; }
    [$sql, $name] = $sets[$what];
    $rows = all($sql);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="steady-ground-' . $name . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8
    if ($rows) fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
}

function send_backup(): void
{
    $tmp = tempnam(sys_get_temp_dir(), 'sg');
    unlink($tmp);
    db()->exec('VACUUM INTO ' . db()->quote($tmp));
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="steady-ground-' . date('Y-m-d') . '.sqlite"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
}
