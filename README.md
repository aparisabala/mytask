# Steady Ground

A small PHP + SQLite app for a 36-month plan: get out of high-interest debt, then build a steady $5,000/month income.

## Run it

Double-click **`start.bat`**. It starts PHP's built-in server and opens http://localhost:8080.
Close the black window to stop it.

Or from a terminal:

```
php -S 127.0.0.1:8080 index.php
```

Requirements: PHP 8.1+ with `pdo_sqlite` (XAMPP's PHP works). No database server and no Composer packages.
On first run the app creates `data/steady.sqlite` and fills it with the plan.

It also runs under XAMPP's Apache if you copy the folder into `htdocs`. The `.htaccess` files block
direct access to `data/`, `lib/`, `views/` and `tests/`.

## Pages

| Page | What it's for |
|---|---|
| **Today** | Current plan month, its tasks, key numbers, quick income/expense entry |
| **Plan** | All 36 months: tick, edit, add or delete tasks; plan vs actual; monthly review with mood |
| **Money** | Record income by source and living costs; per-month breakdown |
| **Loans** | Each loan with its live balance; record payments (split into interest and principal) or additions; change a rate after negotiating |
| **Jobs** | Application tracker with weekly/monthly targets and a status funnel |
| **Report** | Income and debt vs plan (charts), month-by-month table, income streams, costs, applications, tasks by phase; CSV exports |
| **Simulator** | The debt model with editable inputs and scenarios; can load your real loan balance |
| **Settings** | Plan start month, money rules, database backup, restore original tasks |

## Files

```
index.php            router (also the router script for php -S)
lib/db.php           SQLite connection, schema, first-run seed
lib/seed.json        the original plan: phases, months, tasks, targets
lib/model.php        simulator, loan balances, monthly actuals, SVG charts
lib/actions.php      all form handlers (validated, CSRF-protected), CSV export, backup
lib/ui.php           small rendering helpers
lib/app.php          bootstrap, constants, formatting, plan calendar
views/*.php          one file per page, plus layout.php
assets/app.css/.js   styles (light and dark) and two tiny behaviours
tests/run.php        tests: php tests/run.php
```

## Notes

- Entries dated before the plan's start month count toward month 1.
- Debt on a date = each loan's starting amount + additions − (payments − their interest part).
- Backup: Settings → *Download database backup*. To restore, stop the app and replace `data/steady.sqlite`.
- Your database is git-ignored so personal numbers are never committed.
- Built for one person on their own computer: there is no login. Don't expose it to the internet as-is.
