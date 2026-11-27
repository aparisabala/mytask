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
    try {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) throw new InvalidArgumentException('The form expired. Please try again.');
        $msg = run_action((string)($_POST['action'] ?? ''));
        if ($msg !== '') flash($msg);
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        flash('Could not save: ' . $e->getMessage(), 'err');
    }
    $back = (string)($_POST['back'] ?? '?'); // read after the action: adding or deleting a language changes where to go
    if (!str_starts_with($back, '?')) $back = '?';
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
               ON DUPLICATE KEY UPDATE note = VALUES(note), mood = VALUES(mood), updated_at = VALUES(updated_at)',
                [$m, in_str('note', 4000), $mood === null ? null : (int)$mood, date('c')]);
            return 'Review saved.';

        // ---- money ----
        case 'entry_add':
            [$kind, $cat] = array_pad(explode('|', (string)($_POST['cat'] ?? ''), 2), 2, '');
            $cats = $kind === 'income' ? INCOME_CATS : ($kind === 'expense' ? EXPENSE_CATS : []);
            if (!in_array($cat, $cats, true)) throw new InvalidArgumentException('Choose a type from the list.');
            q('INSERT INTO entries(d, kind, category, amount, note, account_id) VALUES (?, ?, ?, ?, ?, ?)',
                [in_date(), $kind, $cat, in_num('amount', 0.01), in_str('note', 200), in_account()]);
            return ($kind === 'income' ? 'Income' : 'Expense') . ' added.';
        case 'entry_delete':
            q('DELETE FROM entries WHERE id = ?', [in_id()]);
            return 'Entry deleted.';

        // ---- loans ----
        case 'loan_add':
            q('INSERT INTO loans(lender, principal, rate, opened, relationship, notes, compounds) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [in_str('lender', 100, true), in_num('principal', 0), in_num('rate', 0, 100), in_date('opened'), in_str('relationship', 100), in_str('notes', 1000), isset($_POST['compounds']) ? 1 : 0]);
            apply_interest((int)db()->lastInsertId());
            return 'Loan added.';
        case 'loan_update':
            $id = in_id(); $compounds = isset($_POST['compounds']) ? 1 : 0;
            q('UPDATE loans SET lender = ?, rate = ?, relationship = ?, notes = ?, compounds = ? WHERE id = ?',
                [in_str('lender', 100, true), in_num('rate', 0, 100), in_str('relationship', 100), in_str('notes', 1000), $compounds, $id]);
            if (!$compounds) q('DELETE FROM loan_moves WHERE loan_id = ? AND auto = 1', [$id]); // the automatic interest records only exist for compounding loans
            apply_interest($id);
            return 'Loan updated.';
        case 'loan_delete':
            q('DELETE FROM loans WHERE id = ?', [in_id()]);
            return 'Loan and its history deleted.';
        case 'move_add':
            $kind = ($_POST['kind'] ?? '') === 'charge' ? 'charge' : 'payment';
            $amount = in_num('amount', 0.01);
            $interest = $kind === 'payment' ? (in_num('interest', 0, null, false) ?? 0.0) : 0.0;
            if ($interest > $amount) throw new InvalidArgumentException('The interest part cannot be more than the payment.');
            $loanId = in_id('loan_id'); $d = in_date();
            q('INSERT INTO loan_moves(loan_id, d, kind, amount, interest, note, account_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$loanId, $d, $kind, $amount, $interest, in_str('note', 200), $kind === 'payment' ? in_account() : null]);
            apply_interest($loanId, $d);
            return $kind === 'payment' ? 'Payment recorded.' : 'Added to the loan balance.';
        case 'sheet_save':
            // One row per loan: paid, interest part (blank = the month's interest, capped at the payment), added to balance.
            $d = in_date();
            $note = in_str('note', 200);
            $acct = in_account(); // which account the payments came out of (optional)
            $num = function (string $k, string $what, string $lender): ?float {
                $raw = trim((string)($_POST[$k] ?? ''));
                if ($raw === '') return null;
                if (!is_numeric($raw) || (float)$raw < 0) throw new InvalidArgumentException("$lender: $what must be a number of 0 or more.");
                return (float)$raw;
            };
            $saved = 0;
            db()->beginTransaction();
            try {
                $balance = array_column(loans_with_balance($d), 'balance', 'id');
                foreach (all('SELECT * FROM loans') as $l) {
                    $id = (int)$l['id']; $who = $l['lender'];
                    $paid = $num("paid_$id", 'the payment', $who);
                    $int = $num("int_$id", 'the interest', $who);
                    $added = $num("add_$id", 'the amount added', $who);
                    if (($paid > 0 || $int > 0 || $added > 0) && !isset($balance[$id])) throw new InvalidArgumentException("$who: this debt starts on {$l['opened']}, after the date you chose.");
                    if ($paid > 0) {
                        $int ??= min($paid, round(max(0, (float)$balance[$id]) * $l['rate'] / 100, 2));
                        if ($int > $paid) throw new InvalidArgumentException("$who: the interest part cannot be more than the payment.");
                        q("INSERT INTO loan_moves(loan_id, d, kind, amount, interest, note, account_id) VALUES (?, ?, 'payment', ?, ?, ?, ?)", [$id, $d, $paid, $int, $note, $acct]);
                        $saved++;
                    } elseif ($int > 0) {
                        throw new InvalidArgumentException("$who: enter the payment as well as its interest part.");
                    }
                    if ($added > 0) {
                        q("INSERT INTO loan_moves(loan_id, d, kind, amount, note) VALUES (?, ?, 'charge', ?, ?)", [$id, $d, $added, $note]);
                        $saved++;
                    }
                }
                if ($saved === 0) throw new InvalidArgumentException('Nothing to save. Enter at least one amount.');
                apply_interest(null, $d); // a payment in a finished month changes that month's unpaid interest
                db()->commit();
            } catch (Throwable $e) {
                db()->rollBack();
                throw $e;
            }
            return $saved === 1 ? '1 record saved.' : "$saved records saved.";
        case 'move_delete':
            $mv = one('SELECT * FROM loan_moves WHERE id = ?', [in_id()]);
            if (!$mv) return 'Already deleted.';
            if ($mv['auto']) throw new InvalidArgumentException('Unpaid interest is added automatically. To remove it, record the interest payment for that month, or untick “Unpaid interest is added” on the loan.');
            q('DELETE FROM loan_moves WHERE id = ?', [$mv['id']]);
            apply_interest((int)$mv['loan_id'], $mv['d']);
            return 'Record deleted.';

        // ---- account ----
        case 'password_change':
            $u = one('SELECT * FROM users WHERE id = ?', [(int)($_SESSION['uid'] ?? 0)]);
            if (!$u) throw new InvalidArgumentException('Please sign in again.');
            if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) throw new InvalidArgumentException('Your current password is wrong.');
            $new = (string)($_POST['new'] ?? '');
            check_password($new);
            if ($new !== (string)($_POST['new2'] ?? '')) throw new InvalidArgumentException('The two new passwords don’t match.');
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
            return 'Password changed.';
        case 'user_add':
            create_user(in_str('name', 80, true), in_str('email', 190, true), (string)($_POST['password'] ?? ''));
            return 'Account added. Give them the email and password; they can change the password in Settings.';
        case 'user_delete':
            $id = in_id();
            if ($id === (int)($_SESSION['uid'] ?? 0)) throw new InvalidArgumentException('You can’t remove your own account while signed in.');
            q('DELETE FROM users WHERE id = ?', [$id]);
            return 'Account removed.';

        // ---- payment dates and reminders ----
        case 'payment_add':
            $repeat = (string)($_POST['repeat_kind'] ?? 'once');
            if (!isset(PAY_REPEATS[$repeat])) throw new InvalidArgumentException('Choose how often it repeats.');
            $loanId = (int)($_POST['loan_id'] ?? 0);
            if ($loanId && !one('SELECT id FROM loans WHERE id = ?', [$loanId])) $loanId = 0;
            q('INSERT INTO payments(title, amount, due, repeat_kind, remind_days, loan_id, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [in_str('title', 100, true), in_num('amount', 0.01, null, false), in_date('due'), $repeat, (int)in_num('remind_days', 0, 60), $loanId ?: null, in_str('note', 200)]);
            return 'Payment date added.';
        case 'payment_delete':
            q('DELETE FROM payments WHERE id = ?', [in_id()]);
            return 'Payment date removed.';
        case 'payment_paid':
            $id = in_id(); $due = in_date('due');
            if (isset($_POST['undo'])) { q('DELETE FROM payment_done WHERE payment_id = ? AND due = ?', [$id, $due]); return 'Marked as not paid.'; }
            q('INSERT IGNORE INTO payment_done(payment_id, due, paid_at) VALUES (?, ?, NOW())', [$id, $due]);
            return 'Marked as paid.' . (one('SELECT loan_id FROM payments WHERE id = ? AND loan_id IS NOT NULL', [$id]) ? ' Record the amount on the Debts page too, so the balance goes down.' : '');
        case 'smtp_save':
            $secure = (string)($_POST['smtp_secure'] ?? 'tls');
            if (!in_array($secure, ['ssl', 'tls', 'none'], true)) $secure = 'tls';
            $from = in_str('smtp_from', 190); $to = in_str('remind_to', 190);
            foreach ([$from, $to] as $a) if ($a !== '' && !filter_var($a, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException("Not a valid email address: $a");
            set_setting('smtp_host', in_str('smtp_host', 190));
            set_setting('smtp_port', (string)(int)in_num('smtp_port', 1, 65535));
            set_setting('smtp_secure', $secure);
            set_setting('smtp_user', in_str('smtp_user', 190));
            if ((string)($_POST['smtp_pass'] ?? '') !== '') set_setting('smtp_pass', (string)$_POST['smtp_pass']); // blank = keep the saved one
            set_setting('smtp_from', $from);
            set_setting('remind_to', $to);
            set_setting('reminders_retry_at', '0');
            return 'Email settings saved. Send a test email to check them.';
        case 'smtp_test':
            try { send_mail((string)setting('remind_to', ''), 'Steady Ground test email', "Email reminders work.\n\nYou'll get one email when a payment is " . REMIND_DAYS_DEFAULT . " days away (or whatever you set for that payment).\n\n— Steady Ground\n"); }
            catch (RuntimeException $e) { throw new InvalidArgumentException($e->getMessage()); }
            return 'Test email sent to ' . setting('remind_to') . '. Check the inbox (and spam folder).';
        case 'reminders_run':
            try { $n = send_due_reminders(); } catch (RuntimeException $e) { throw new InvalidArgumentException($e->getMessage()); }
            set_setting('reminders_error', '');
            return $n ? "Reminder sent for $n payment" . ($n === 1 ? '' : 's') . '.' : 'Nothing is due for a reminder right now.';

        // ---- balances: accounts, set balance, transfers ----
        case 'account_add':
            $kind = (string)($_POST['kind'] ?? 'bank');
            if (!isset(ACCOUNT_KINDS[$kind])) $kind = 'other';
            q('INSERT INTO accounts(name, kind, sort) VALUES (?, ?, ?)', [in_str('name', 60, true), $kind, (int)val('SELECT COALESCE(MAX(sort), 0) + 1 FROM accounts')]);
            $id = (int)db()->lastInsertId();
            $amount = in_num('amount', -1e12, 1e12, false);
            if ($amount !== null) q('INSERT INTO account_balances(account_id, d, amount, note) VALUES (?, ?, ?, ?)', [$id, in_date(), $amount, 'Starting balance']);
            return 'Account added.';
        case 'account_set':
            $id = in_account('id') ?? throw new InvalidArgumentException('Choose an account.');
            q('INSERT INTO account_balances(account_id, d, amount, note) VALUES (?, ?, ?, ?)', [$id, in_date(), in_num('amount', -1e12, 1e12), in_str('note', 200)]);
            return 'Balance updated.';
        case 'account_update':
            $id = in_account('id') ?? throw new InvalidArgumentException('Choose an account.');
            $kind = (string)($_POST['kind'] ?? 'bank');
            q('UPDATE accounts SET name = ?, kind = ? WHERE id = ?', [in_str('name', 60, true), isset(ACCOUNT_KINDS[$kind]) ? $kind : 'other', $id]);
            return 'Account saved.';
        case 'account_delete':
            q('DELETE FROM accounts WHERE id = ?', [in_id()]);
            return 'Account removed. Its income, costs and payments are kept, just without an account.';
        case 'transfer_add':
            $from = in_account('from_id'); $to = in_account('to_id');
            if (!$from || !$to) throw new InvalidArgumentException('Choose both accounts.');
            if ($from === $to) throw new InvalidArgumentException('Choose two different accounts.');
            q('INSERT INTO transfers(d, from_id, to_id, amount, note) VALUES (?, ?, ?, ?, ?)', [in_date(), $from, $to, in_num('amount', 0.01), in_str('note', 200)]);
            return 'Transfer recorded.';
        case 'transfer_delete':
            q('DELETE FROM transfers WHERE id = ?', [in_id()]);
            return 'Transfer deleted.';

        // ---- money you lent ----
        case 'lend_add':
            $lent = in_date('lent_on'); $due = in_date('due');
            if ($due < $lent) throw new InvalidArgumentException('The return date must be on or after the day you lent it.');
            q('INSERT INTO lendings(borrower, amount, rate, lent_on, due, account_id, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [in_str('borrower', 100, true), in_num('amount', 0.01), in_num('rate', 0, 100, false) ?? 0.0, $lent, $due, in_account(), in_str('note', 200)]);
            return 'Added. The expected return now counts in your debt-free date.';
        case 'lend_returned':
            $l = one('SELECT * FROM lendings WHERE id = ? AND returned_on IS NULL', [in_id()]);
            if (!$l) throw new InvalidArgumentException('Already marked as returned.');
            $d = in_date(); $amount = in_num('amount', 0.01); $acct = in_account();
            db()->beginTransaction();
            try {
                q('UPDATE lendings SET returned_on = ?, returned_amount = ? WHERE id = ?', [$d, $amount, $l['id']]);
                q("INSERT INTO entries(d, kind, category, amount, note, account_id) VALUES (?, 'income', 'Money returned to me', ?, ?, ?)",
                    [$d, $amount, 'From ' . $l['borrower'], $acct]);
                db()->commit();
            } catch (Throwable $e) { db()->rollBack(); throw $e; }
            return 'Marked as returned and added to this month’s income.';
        case 'lend_due':
            $l = one('SELECT * FROM lendings WHERE id = ?', [in_id()]);
            if (!$l) throw new InvalidArgumentException('Not found.');
            $due = in_date('due');
            if ($due < $l['lent_on']) throw new InvalidArgumentException('The return date must be on or after the day you lent it.');
            q('UPDATE lendings SET due = ? WHERE id = ?', [$due, $l['id']]);
            return 'Return date changed to ' . date('j M Y', strtotime($due)) . '.';
        case 'lend_delete':
            q('DELETE FROM lendings WHERE id = ?', [in_id()]);
            return 'Removed.';

        // ---- income plan ----
        case 'income_plan_add':
            $kind = (string)($_POST['kind'] ?? '');
            if (!isset(INCOME_KINDS[$kind])) throw new InvalidArgumentException('Choose fixed, extra or future income.');
            $ym = function (string $k, bool $required): ?string {
                $v = trim((string)($_POST[$k] ?? ''));
                if ($v === '' && !$required) return null;
                if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v)) throw new InvalidArgumentException('Choose a valid month.');
                return $v;
            };
            $from = $ym('from_month', true);
            $to = $kind === 'extra' ? null : $ym('to_month', false);
            if ($to !== null && $to < $from) throw new InvalidArgumentException('“Until” must be the same as or after “From”.');
            $cat = (string)($_POST['category'] ?? '');
            q('INSERT INTO income_plan(kind, source, category, amount, from_month, to_month, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$kind, in_str('source', 100, true), in_array($cat, INCOME_CATS, true) ? $cat : '', in_num('amount', 0.01), $from, $to, in_str('note', 200)]);
            return INCOME_KINDS[$kind] . ' income added to the plan.';
        case 'income_plan_delete':
            q('DELETE FROM income_plan WHERE id = ?', [in_id()]);
            return 'Removed from the income plan.';

        // ---- languages ----
        case 'study_add':
            $langId = in_id('lang_id');
            if (!one('SELECT id FROM languages WHERE id = ?', [$langId])) throw new InvalidArgumentException('Unknown language.');
            $skill = (string)($_POST['skill'] ?? '');
            q('INSERT INTO study_log(lang_id, d, minutes, words, skill, note) VALUES (?, ?, ?, ?, ?, ?)',
                [$langId, in_date(), (int)in_num('minutes', 1, 1440), (int)(in_num('words', 0, 10000, false) ?? 0), in_array($skill, STUDY_SKILLS, true) ? $skill : '', in_str('note', 200)]);
            return 'Study time logged.';
        case 'study_delete':
            q('DELETE FROM study_log WHERE id = ?', [in_id()]);
            return 'Entry deleted.';
        case 'ltask_toggle':
            $done = isset($_POST['done']) ? 1 : 0;
            q('UPDATE lang_tasks SET done = ?, done_at = CASE WHEN ? = 1 THEN ? ELSE NULL END WHERE id = ?', [$done, $done, date('c'), in_id()]);
            return '';
        case 'lang_add':
            $template = ($_POST['template'] ?? '') === 'chinese' ? 'chinese' : 'generic';
            $name = in_str('name', 60, $template === 'generic');
            $start = (string)($_POST['start'] ?? '');
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $start)) throw new InvalidArgumentException('Choose a start month.');
            $id = lang_create($template, $name, $start, (int)in_num('daily_min', 5, 600));
            $_POST['back'] = '?p=goals&l=' . $id . '#learn';
            return 'Language added with its 36-month timeline.';
        case 'lang_update':
            $start = (string)($_POST['start'] ?? '');
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $start)) throw new InvalidArgumentException('Choose a start month.');
            q('UPDATE languages SET name = ?, start = ?, daily_min = ? WHERE id = ?', [in_str('name', 60, true), $start, (int)in_num('daily_min', 5, 600), in_id()]);
            return 'Saved.';
        case 'lang_delete':
            q('DELETE FROM languages WHERE id = ?', [in_id()]);
            $_POST['back'] = '?p=goals#learn';
            return 'Language and its study log deleted.';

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
            set_setting('family', (string)in_num('family', 0));
            set_setting('personal', (string)in_num('personal', 0));
            set_setting('negotiate', isset($_POST['negotiate']) ? '1' : '0');
            set_setting('rate2', (string)in_num('rate2', 0, 100));
            set_setting('neg_month', (string)(int)in_num('neg_month', 1, 36));
            $sc = (string)($_POST['scenario'] ?? 'base');
            set_setting('scenario', isset(SCENARIOS[$sc]) ? $sc : 'base');
            return 'Simulator updated.';
        case 'settings_save':
            $start = (string)($_POST['start'] ?? '');
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $start)) throw new InvalidArgumentException('Choose a start month.');
            set_setting('start', $start);
            set_setting('buffer_share', (string)(in_num('buffer_share', 0, 100) / 100));
            set_setting('allowance_share', (string)(in_num('allowance_share', 0, 100) / 100));
            set_setting('allowance_threshold', (string)in_num('allowance_threshold', 0));
            set_setting('usd_rate', (string)in_num('usd_rate', 1, 1000));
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
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="steady-ground-' . date('Y-m-d') . '.sql"');
    sql_dump(fopen('php://output', 'w'));
}

/** A complete .sql dump of the app's database (tables and rows). Import it in phpMyAdmin or with the mysql client to restore. */
function sql_dump($out): void
{
    $pdo = db();
    fwrite($out, "-- Steady Ground backup, " . date('Y-m-d H:i') . "\n-- Restore: import this file into an empty database (phpMyAdmin → Import).\n\n"
        . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        fwrite($out, "DROP TABLE IF EXISTS `$t`;\n$create;\n\n");
        $rows = $pdo->query("SELECT * FROM `$t`" . ($t === 'settings' ? " WHERE k <> 'smtp_pass'" : ''));
        $batch = [];
        while ($r = $rows->fetch(PDO::FETCH_ASSOC)) {
            $batch[] = '(' . implode(', ', array_map(fn($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? var_export($v, true) : $pdo->quote((string)$v)), $r)) . ')';
            if (count($batch) === 200) { fwrite($out, "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
        }
        if ($batch) fwrite($out, "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n");
        fwrite($out, "\n");
    }
    fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
}
