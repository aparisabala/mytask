# Steady Ground

A small PHP + MySQL app for a 36-month plan: get out of high-interest debt, then build a steady $5,000/month income.

## Deploy to a subdomain

Needs PHP 8.1+ with `pdo_mysql`, MySQL 8 or MariaDB 10.4+, and Apache (the `.htaccess` files lock down everything except `index.php` and `assets/`). No Composer packages.

1. **Create a database and a user** in your host's control panel (cPanel → MySQL Databases), and give the user all privileges on it.
2. **Upload the folder** to the subdomain's document root, e.g. `public_html/plan/`. You don't need `tests/`, `data/` or `.git`.
3. **Copy `config.local.example.php` to `config.local.php`** and fill in the database name, user and password.
4. **Turn on HTTPS** for the subdomain (most hosts: SSL/TLS → AutoSSL or Let's Encrypt), so passwords never travel in plain text.
5. **Open the subdomain.** The app creates its tables, and the first visit asks you to create your account.
6. **Move your data** (optional): on this PC, Settings → *Download database backup*; on the host, import that `.sql` file in phpMyAdmin.
7. **Email reminders:** Settings → Email reminders (SMTP). Then add a daily cron job (cPanel → Cron Jobs), for example at 08:00:

   ```
   0 8 * * * php /home/USER/public_html/plan/tools/send-reminders.php >/dev/null 2>&1
   ```

   Without the cron job, reminders still go out the first time someone opens the app each day.

Errors are never shown to visitors; they go to the server's PHP error log.

### On this PC (XAMPP)

Put the folder in `htdocs` and open it in the browser. With no `config.local.php` it connects as XAMPP's `root` with no password on 127.0.0.1 and creates the database `steady_ground` itself. Settings can also come from `STEADY_DB_HOST`, `STEADY_DB_PORT`, `STEADY_DB_NAME`, `STEADY_DB_USER`, `STEADY_DB_PASS`. On Windows, schedule `tools\send-reminders.bat` for daily reminders.

Moving from the older SQLite version: `php tools/sqlite-to-mysql.php` copies `data/steady.sqlite` into MySQL once.

## Pages

| Menu | Page | What it's for |
|---|---|---|
| Today | Today | Current plan month, its tasks, key numbers, quick income/expense entry |
| Overview | Overview | One verdict per area, what needs attention, the 36-month path |
| Money | Income & costs | Record income by source and living costs; per-month breakdown |
| Money | Income plan | Planned income: fixed (monthly), extra (one-off), future (expected). Every target comes from here |
| Money | Payment dates | Due dates (once, monthly, yearly) with an email reminder 10 days before; mark paid |
| Debts | Debts | All debts: add, record payments for several at once, each debt's history and edits, month-by-month grid; unpaid interest can add up automatically |
| Goals | Plan | All 36 months: tick, edit, add or delete tasks; plan vs actual; monthly review with mood |
| Goals | Jobs | Application tracker with a status funnel |
| Goals | Learn | Languages (Chinese first) on a 36-month timeline with tasks, exams and a study log |
| Reports | Report | Income and debt vs plan, month-by-month table, streams, costs, applications; CSV exports |
| Reports | Simulator | The debt model; debt and rate come from Debts, income from the Income plan |
| Settings | Settings | Plan start, money rules, exchange rate, email reminders, your account and other people, backup |

## Files

```
index.php            router, sign-in gate, error page
lib/db.php           MySQL connection, schema, first-run seed
lib/seed.json        the original plan: phases, months, tasks, targets
lib/model.php        simulator, loan balances, monthly actuals, SVG charts
lib/actions.php      all form handlers (validated, CSRF-protected), CSV export, backup
lib/auth.php         sign-in, accounts, lockout after wrong passwords
lib/learn.php        languages, stages, study log (content in lib/languages.json)
lib/payments.php     payment dates and reminders
lib/mail.php         small SMTP sender
tools/               send-reminders.php (cron), sqlite-to-mysql.php (one-time move)
lib/ui.php           small rendering helpers
lib/app.php          bootstrap, constants, formatting, plan calendar
views/*.php          one file per page, plus layout.php
assets/app.css/.js   styles (light and dark) and two tiny behaviours
tests/run.php        tests: php tests/run.php
```

## Notes

- Entries dated before the plan's start month count toward month 1.
- Debt on a date = each loan's starting amount + additions − (payments − their interest part).
- Backup: Settings → *Download database backup* gives a `.sql` file. To restore, import it in phpMyAdmin (Import tab).
- `config.local.php` and the old SQLite file are git-ignored, so passwords and personal numbers are never committed. Backups leave out the mail password.
- Every page needs a sign-in. The first visit creates the first account; add others in Settings. 5 wrong passwords block sign-in from that address for 15 minutes.
- Amounts are in taka. The built-in plan text was written in dollars and is shown in taka at the rate in Settings.
