<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The site app's tables (Steady Ground, moved from oldMyTask), MySQL / MariaDB.
 *
 * Every person who signs up has their own plan: each table has a user_id (deleting a user deletes their data).
 * phases and months are the plan template everyone shares; they are filled here from resources/data/site/seed.json.
 * Each user's own copy of the tasks, their settings and first language are added when they sign up
 * (App\Services\Site\Install::seedUser).
 *
 * Amounts are DOUBLE (not DECIMAL) so they come back as PHP floats.
 * The job applications table is called job_applications (not "jobs", which Laravel's queue uses).
 */
return new class extends Migration
{
    private const TABLES = ['lendings', 'transfers', 'account_balances', 'reminder_log', 'payment_done', 'payments', 'login_attempts',
        'income_plan', 'study_log', 'lang_tasks', 'lang_stages', 'languages', 'job_applications', 'loan_moves', 'loans', 'entries',
        'accounts', 'reviews', 'tasks', 'months', 'phases', 'settings'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
        });

        // The site app is written for MySQL / MariaDB. Elsewhere (the admin tests' SQLite database) it has no tables.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $e ='ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $owner = 'user_id BIGINT UNSIGNED NOT NULL';
        $fk = 'FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE';
        foreach ([
            "CREATE TABLE settings ($owner, k VARCHAR(64) NOT NULL, v TEXT NOT NULL, PRIMARY KEY (user_id, k), $fk) $e",
            "CREATE TABLE phases (
              id INT PRIMARY KEY, name VARCHAR(100) NOT NULL, from_m INT NOT NULL, to_m INT NOT NULL,
              goal TEXT NOT NULL, target TEXT NOT NULL, if_behind TEXT NOT NULL) $e",
            "CREATE TABLE months (
              m INT PRIMARY KEY CHECK (m BETWEEN 1 AND 36), title VARCHAR(255) NOT NULL,
              milestone TEXT NOT NULL, base_income DOUBLE NOT NULL) $e",
            "CREATE TABLE tasks (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, m INT NOT NULL, sort INT NOT NULL DEFAULT 0, text VARCHAR(300) NOT NULL,
              done TINYINT NOT NULL DEFAULT 0, done_at VARCHAR(40) NULL,
              KEY tasks_m (user_id, m), FOREIGN KEY (m) REFERENCES months(m), $fk) $e",
            "CREATE TABLE reviews (
              $owner, m INT NOT NULL, note TEXT NOT NULL, mood TINYINT NULL CHECK (mood BETWEEN 1 AND 5), updated_at VARCHAR(40) NULL,
              PRIMARY KEY (user_id, m), FOREIGN KEY (m) REFERENCES months(m), $fk) $e",
            "CREATE TABLE accounts (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, name VARCHAR(60) NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'bank'
              CHECK (kind IN ('bank','mobile','cash','other')), sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1, $fk) $e",
            "CREATE TABLE entries (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, d DATE NOT NULL,
              kind VARCHAR(10) NOT NULL CHECK (kind IN ('income','expense')), category VARCHAR(60) NOT NULL,
              amount DOUBLE NOT NULL CHECK (amount > 0), note VARCHAR(200) NOT NULL DEFAULT '', account_id INT NULL,
              KEY entries_d (user_id, d), FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL, $fk) $e",
            "CREATE TABLE loans (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, lender VARCHAR(100) NOT NULL, principal DOUBLE NOT NULL CHECK (principal >= 0),
              rate DOUBLE NOT NULL CHECK (rate >= 0), opened DATE NOT NULL,
              relationship VARCHAR(100) NOT NULL DEFAULT '', notes TEXT NOT NULL, compounds TINYINT NOT NULL DEFAULT 0, $fk) $e",
            "CREATE TABLE loan_moves (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, loan_id INT NOT NULL, d DATE NOT NULL,
              kind VARCHAR(10) NOT NULL CHECK (kind IN ('payment','charge')),
              amount DOUBLE NOT NULL CHECK (amount > 0), interest DOUBLE NOT NULL DEFAULT 0 CHECK (interest >= 0 AND interest <= amount),
              note VARCHAR(200) NOT NULL DEFAULT '', auto TINYINT NOT NULL DEFAULT 0, account_id INT NULL,
              KEY loan_moves_d (user_id, d), FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
              FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL, $fk) $e",
            "CREATE TABLE job_applications (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, d DATE NOT NULL, company VARCHAR(120) NOT NULL, role VARCHAR(120) NOT NULL DEFAULT '',
              channel VARCHAR(60) NOT NULL DEFAULT '', status VARCHAR(20) NOT NULL DEFAULT 'applied', rate DOUBLE NULL,
              next_step VARCHAR(200) NOT NULL DEFAULT '', KEY job_applications_d (user_id, d), $fk) $e",
            "CREATE TABLE languages (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, name VARCHAR(60) NOT NULL, native VARCHAR(30) NOT NULL DEFAULT '',
              level_system VARCHAR(20) NOT NULL DEFAULT '', start CHAR(7) NOT NULL,
              daily_min INT NOT NULL DEFAULT 30 CHECK (daily_min BETWEEN 5 AND 600), $fk) $e",
            "CREATE TABLE lang_stages (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, lang_id INT NOT NULL, from_m INT NOT NULL, to_m INT NOT NULL,
              name VARCHAR(60) NOT NULL, goal TEXT NOT NULL, words INT NOT NULL DEFAULT 0, exam VARCHAR(60) NOT NULL DEFAULT '',
              FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE lang_tasks (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, lang_id INT NOT NULL, m INT NOT NULL CHECK (m BETWEEN 1 AND 36),
              sort INT NOT NULL DEFAULT 0, text VARCHAR(300) NOT NULL, done TINYINT NOT NULL DEFAULT 0, done_at VARCHAR(40) NULL,
              KEY lang_tasks_m (lang_id, m), FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE study_log (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, lang_id INT NOT NULL, d DATE NOT NULL,
              minutes INT NOT NULL CHECK (minutes BETWEEN 1 AND 1440), words INT NOT NULL DEFAULT 0 CHECK (words >= 0),
              skill VARCHAR(30) NOT NULL DEFAULT '', note VARCHAR(200) NOT NULL DEFAULT '',
              KEY study_log_d (lang_id, d), FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE income_plan (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, kind VARCHAR(10) NOT NULL CHECK (kind IN ('fixed','extra','future')),
              source VARCHAR(100) NOT NULL, category VARCHAR(60) NOT NULL DEFAULT '', amount DOUBLE NOT NULL CHECK (amount > 0),
              from_month CHAR(7) NOT NULL, to_month CHAR(7) NULL, note VARCHAR(200) NOT NULL DEFAULT '', $fk) $e",
            // Wrong sign-in tries per IP address (not per user: they happen before anyone is signed in).
            "CREATE TABLE login_attempts (
              id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL, KEY login_attempts_ip (ip, at)) $e",
            "CREATE TABLE payments (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, title VARCHAR(100) NOT NULL, amount DOUBLE NULL CHECK (amount IS NULL OR amount > 0),
              due DATE NOT NULL, repeat_kind VARCHAR(10) NOT NULL DEFAULT 'once' CHECK (repeat_kind IN ('once','monthly','yearly')),
              remind_days INT NOT NULL DEFAULT 10 CHECK (remind_days BETWEEN 0 AND 60), loan_id INT NULL,
              note VARCHAR(200) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1,
              FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE SET NULL, $fk) $e",
            "CREATE TABLE payment_done (
              $owner, payment_id INT NOT NULL, due DATE NOT NULL, paid_at DATETIME NOT NULL, PRIMARY KEY (payment_id, due),
              FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE reminder_log (
              $owner, payment_id INT NOT NULL, due DATE NOT NULL, sent_at DATETIME NOT NULL, PRIMARY KEY (payment_id, due),
              FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE account_balances (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, account_id INT NOT NULL, d DATE NOT NULL, amount DOUBLE NOT NULL,
              note VARCHAR(200) NOT NULL DEFAULT '', KEY account_balances_d (account_id, d),
              FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE transfers (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, d DATE NOT NULL, from_id INT NOT NULL, to_id INT NOT NULL,
              amount DOUBLE NOT NULL CHECK (amount > 0), note VARCHAR(200) NOT NULL DEFAULT '', CHECK (from_id <> to_id),
              FOREIGN KEY (from_id) REFERENCES accounts(id) ON DELETE CASCADE, FOREIGN KEY (to_id) REFERENCES accounts(id) ON DELETE CASCADE, $fk) $e",
            "CREATE TABLE lendings (
              id INT AUTO_INCREMENT PRIMARY KEY, $owner, borrower VARCHAR(100) NOT NULL, amount DOUBLE NOT NULL CHECK (amount > 0),
              rate DOUBLE NOT NULL DEFAULT 0 CHECK (rate >= 0), lent_on DATE NOT NULL, due DATE NOT NULL, account_id INT NULL,
              note VARCHAR(200) NOT NULL DEFAULT '', returned_on DATE NULL, returned_amount DOUBLE NULL,
              FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL, $fk) $e",
        ] as $sql) {
            DB::statement($sql);
        }

        // The shared plan template.
        $s = json_decode((string) file_get_contents(resource_path('data/site/seed.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($s['phases'] as $p) {
            DB::table('phases')->insert(['id' => $p['id'], 'name' => $p['name'], 'from_m' => $p['from'], 'to_m' => $p['to'],
                'goal' => $p['goal'], 'target' => $p['tgt'], 'if_behind' => $p['behind']]);
        }
        foreach ($s['months'] as $m) {
            DB::table('months')->insert(['m' => $m['m'], 'title' => $m['title'], 'milestone' => $m['milestone'], 'base_income' => $m['base_income']]);
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $t) {
            Schema::dropIfExists($t);
        }
        Schema::enableForeignKeyConstraints();
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_login_at');
        });
    }
};
