<?php
declare(strict_types=1);

/*
 * MySQL / MariaDB connection, schema and first-run seed.
 * Connection settings come from config.local.php (if present), then STEADY_DB_* environment variables,
 * then XAMPP's defaults: 127.0.0.1:3306, user root, no password, database steady_ground.
 * The database is created on first run. Tests point STEADY_DB_NAME at a throwaway database.
 */

const SCHEMA_VERSION = '6';

function db_config(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $local = is_file(__DIR__ . '/../config.local.php') ? (array)require __DIR__ . '/../config.local.php' : [];
    $env = fn(string $k, string $def) => $local[$k] ?? (getenv('STEADY_DB_' . strtoupper($k)) ?: $def);
    return $c = ['host' => $env('host', '127.0.0.1'), 'port' => $env('port', '3306'), 'name' => $env('name', 'steady_ground'),
        'user' => $env('user', 'root'), 'pass' => (string)($local['pass'] ?? getenv('STEADY_DB_PASS') ?: '')];
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = db_config();
    if (!preg_match('/^\w+$/', $c['name'])) throw new RuntimeException('Database name may only contain letters, digits and _.');
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true, // allows a named parameter to appear twice; ints and floats still come back typed (PHP 8.1+)
    ];
    $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4";
    try {
        // Normal case, and the only one on most hosting: the database already exists (made in the control panel).
        $pdo = new PDO("$dsn;dbname={$c['name']}", $c['user'], $c['pass'], $opts);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1049) throw $e; // 1049 = unknown database; anything else is a real problem
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $opts);  // local XAMPP: create it on first run
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$c['name']}`");
    }
    $pdo->exec("SET time_zone = '+06:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
    if (schema_version($pdo) !== SCHEMA_VERSION) {
        migrate($pdo);
        $pdo->exec("INSERT INTO settings(k, v) VALUES ('schema_version', '" . SCHEMA_VERSION . "') ON DUPLICATE KEY UPDATE v = VALUES(v)");
    }
    seed($pdo);
    to_taka($pdo);
    // First language, once: Chinese, on the plan's own timeline. Deleting it later doesn't bring it back.
    if (!$pdo->query("SELECT 1 FROM settings WHERE k = 'langs_seeded'")->fetchColumn()) {
        $start = (string)($pdo->query("SELECT v FROM settings WHERE k = 'start'")->fetchColumn() ?: date('Y-m'));
        lang_create('chinese', '', $start, 30);
        $pdo->exec("INSERT INTO settings(k, v) VALUES ('langs_seeded', '1')");
    }
    return $pdo;
}

function schema_version(PDO $pdo): ?string
{
    try {
        $v = $pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
        return $v === false ? null : (string)$v;
    } catch (PDOException $e) {
        return null; // no settings table yet
    }
}

/**
 * Once per database: amounts in your settings (costs, allowance threshold) were in dollars;
 * convert them to taka at the default rate. Plan targets and plan text stay in dollars and convert on display.
 */
function to_taka(PDO $pdo): void
{
    if ($pdo->query("SELECT 1 FROM settings WHERE k = 'currency'")->fetchColumn()) return;
    $rate = (float)($pdo->query("SELECT v FROM settings WHERE k = 'usd_rate'")->fetchColumn() ?: USD_RATE_DEFAULT);
    $pdo->beginTransaction();
    $up = $pdo->prepare('UPDATE settings SET v = ? WHERE k = ?');
    foreach (['family', 'personal', 'allowance_threshold'] as $k) {
        $v = $pdo->query('SELECT v FROM settings WHERE k = ' . $pdo->quote($k))->fetchColumn();
        if ($v !== false) $up->execute([(string)round((float)$v * $rate), $k]);
    }
    $pdo->prepare("INSERT IGNORE INTO settings(k, v) VALUES ('usd_rate', ?), ('currency', 'BDT')")->execute([(string)$rate]);
    $pdo->commit();
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

/** All tables. Amounts are DOUBLE (not DECIMAL) so they come back as PHP floats, like before. */
function migrate(PDO $pdo): void
{
    $engine = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    foreach ([
        "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) PRIMARY KEY, v TEXT NOT NULL) $engine",
        "CREATE TABLE IF NOT EXISTS phases (
          id INT PRIMARY KEY, name VARCHAR(100) NOT NULL, from_m INT NOT NULL, to_m INT NOT NULL,
          goal TEXT NOT NULL, target TEXT NOT NULL, if_behind TEXT NOT NULL DEFAULT '') $engine",
        "CREATE TABLE IF NOT EXISTS months (
          m INT PRIMARY KEY CHECK (m BETWEEN 1 AND 36), title VARCHAR(255) NOT NULL,
          milestone TEXT NOT NULL, base_income DOUBLE NOT NULL) $engine",
        "CREATE TABLE IF NOT EXISTS tasks (
          id INT AUTO_INCREMENT PRIMARY KEY, m INT NOT NULL, sort INT NOT NULL DEFAULT 0, text VARCHAR(300) NOT NULL,
          done TINYINT NOT NULL DEFAULT 0, done_at VARCHAR(40) NULL,
          KEY tasks_m (m), FOREIGN KEY (m) REFERENCES months(m)) $engine",
        "CREATE TABLE IF NOT EXISTS reviews (
          m INT PRIMARY KEY, note TEXT NOT NULL DEFAULT '', mood TINYINT NULL CHECK (mood BETWEEN 1 AND 5), updated_at VARCHAR(40) NULL,
          FOREIGN KEY (m) REFERENCES months(m)) $engine",
        "CREATE TABLE IF NOT EXISTS entries (
          id INT AUTO_INCREMENT PRIMARY KEY, d DATE NOT NULL,
          kind VARCHAR(10) NOT NULL CHECK (kind IN ('income','expense')), category VARCHAR(60) NOT NULL,
          amount DOUBLE NOT NULL CHECK (amount > 0), note VARCHAR(200) NOT NULL DEFAULT '', KEY entries_d (d)) $engine",
        "CREATE TABLE IF NOT EXISTS loans (
          id INT AUTO_INCREMENT PRIMARY KEY, lender VARCHAR(100) NOT NULL, principal DOUBLE NOT NULL CHECK (principal >= 0),
          rate DOUBLE NOT NULL CHECK (rate >= 0), opened DATE NOT NULL,
          relationship VARCHAR(100) NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '', compounds TINYINT NOT NULL DEFAULT 0) $engine",
        "CREATE TABLE IF NOT EXISTS loan_moves (
          id INT AUTO_INCREMENT PRIMARY KEY, loan_id INT NOT NULL, d DATE NOT NULL,
          kind VARCHAR(10) NOT NULL CHECK (kind IN ('payment','charge')),
          amount DOUBLE NOT NULL CHECK (amount > 0), interest DOUBLE NOT NULL DEFAULT 0 CHECK (interest >= 0 AND interest <= amount),
          note VARCHAR(200) NOT NULL DEFAULT '', auto TINYINT NOT NULL DEFAULT 0,
          KEY loan_moves_d (d), FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS jobs (
          id INT AUTO_INCREMENT PRIMARY KEY, d DATE NOT NULL, company VARCHAR(120) NOT NULL, role VARCHAR(120) NOT NULL DEFAULT '',
          channel VARCHAR(60) NOT NULL DEFAULT '', status VARCHAR(20) NOT NULL DEFAULT 'applied', rate DOUBLE NULL,
          next_step VARCHAR(200) NOT NULL DEFAULT '') $engine",
        "CREATE TABLE IF NOT EXISTS languages (
          id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, native VARCHAR(30) NOT NULL DEFAULT '',
          level_system VARCHAR(20) NOT NULL DEFAULT '', start CHAR(7) NOT NULL,
          daily_min INT NOT NULL DEFAULT 30 CHECK (daily_min BETWEEN 5 AND 600)) $engine",
        "CREATE TABLE IF NOT EXISTS lang_stages (
          id INT AUTO_INCREMENT PRIMARY KEY, lang_id INT NOT NULL, from_m INT NOT NULL, to_m INT NOT NULL,
          name VARCHAR(60) NOT NULL, goal TEXT NOT NULL DEFAULT '', words INT NOT NULL DEFAULT 0, exam VARCHAR(60) NOT NULL DEFAULT '',
          FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS lang_tasks (
          id INT AUTO_INCREMENT PRIMARY KEY, lang_id INT NOT NULL, m INT NOT NULL CHECK (m BETWEEN 1 AND 36),
          sort INT NOT NULL DEFAULT 0, text VARCHAR(300) NOT NULL, done TINYINT NOT NULL DEFAULT 0, done_at VARCHAR(40) NULL,
          KEY lang_tasks_m (lang_id, m), FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS study_log (
          id INT AUTO_INCREMENT PRIMARY KEY, lang_id INT NOT NULL, d DATE NOT NULL,
          minutes INT NOT NULL CHECK (minutes BETWEEN 1 AND 1440), words INT NOT NULL DEFAULT 0 CHECK (words >= 0),
          skill VARCHAR(30) NOT NULL DEFAULT '', note VARCHAR(200) NOT NULL DEFAULT '',
          KEY study_log_d (lang_id, d), FOREIGN KEY (lang_id) REFERENCES languages(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS income_plan (
          id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(10) NOT NULL CHECK (kind IN ('fixed','extra','future')),
          source VARCHAR(100) NOT NULL, category VARCHAR(60) NOT NULL DEFAULT '', amount DOUBLE NOT NULL CHECK (amount > 0),
          from_month CHAR(7) NOT NULL, to_month CHAR(7) NULL, note VARCHAR(200) NOT NULL DEFAULT '') $engine",
        "CREATE TABLE IF NOT EXISTS users (
          id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
          password_hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL) $engine",
        "CREATE TABLE IF NOT EXISTS login_attempts (
          id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL, KEY login_attempts_ip (ip, at)) $engine",
        "CREATE TABLE IF NOT EXISTS payments (
          id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(100) NOT NULL, amount DOUBLE NULL CHECK (amount IS NULL OR amount > 0),
          due DATE NOT NULL, repeat_kind VARCHAR(10) NOT NULL DEFAULT 'once' CHECK (repeat_kind IN ('once','monthly','yearly')),
          remind_days INT NOT NULL DEFAULT 10 CHECK (remind_days BETWEEN 0 AND 60), loan_id INT NULL,
          note VARCHAR(200) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1,
          FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE SET NULL) $engine",
        "CREATE TABLE IF NOT EXISTS payment_done (
          payment_id INT NOT NULL, due DATE NOT NULL, paid_at DATETIME NOT NULL, PRIMARY KEY (payment_id, due),
          FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS reminder_log (
          payment_id INT NOT NULL, due DATE NOT NULL, sent_at DATETIME NOT NULL, PRIMARY KEY (payment_id, due),
          FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS accounts (
          id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'bank'
          CHECK (kind IN ('bank','mobile','cash','other')), sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1) $engine",
        "CREATE TABLE IF NOT EXISTS account_balances (
          id INT AUTO_INCREMENT PRIMARY KEY, account_id INT NOT NULL, d DATE NOT NULL, amount DOUBLE NOT NULL,
          note VARCHAR(200) NOT NULL DEFAULT '', KEY account_balances_d (account_id, d),
          FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS transfers (
          id INT AUTO_INCREMENT PRIMARY KEY, d DATE NOT NULL, from_id INT NOT NULL, to_id INT NOT NULL,
          amount DOUBLE NOT NULL CHECK (amount > 0), note VARCHAR(200) NOT NULL DEFAULT '', CHECK (from_id <> to_id),
          FOREIGN KEY (from_id) REFERENCES accounts(id) ON DELETE CASCADE, FOREIGN KEY (to_id) REFERENCES accounts(id) ON DELETE CASCADE) $engine",
        "CREATE TABLE IF NOT EXISTS lendings (
          id INT AUTO_INCREMENT PRIMARY KEY, borrower VARCHAR(100) NOT NULL, amount DOUBLE NOT NULL CHECK (amount > 0),
          rate DOUBLE NOT NULL DEFAULT 0 CHECK (rate >= 0), lent_on DATE NOT NULL, due DATE NOT NULL, account_id INT NULL,
          note VARCHAR(200) NOT NULL DEFAULT '', returned_on DATE NULL, returned_amount DOUBLE NULL,
          FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL) $engine",
    ] as $sql) $pdo->exec($sql);
    // Added later: which account an income/cost entry or a debt payment went through (optional).
    foreach (['entries', 'loan_moves'] as $t) {
        if (!column_exists($pdo, $t, 'account_id')) {
            $pdo->exec("ALTER TABLE `$t` ADD COLUMN account_id INT NULL, ADD FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL");
        }
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $s = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $s->execute([$table, $column]);
    return (bool)$s->fetchColumn();
}

function seed_data(): array
{
    return json_decode((string)file_get_contents(__DIR__ . '/seed.json'), true, 512, JSON_THROW_ON_ERROR);
}

function seed(PDO $pdo): void
{
    if ((int)$pdo->query('SELECT COUNT(*) FROM months')->fetchColumn() > 0) return;
    $s = seed_data();
    $d = $s['defaults'];
    $r = $s['rules'];
    $pdo->beginTransaction();
    $set = $pdo->prepare('INSERT IGNORE INTO settings(k, v) VALUES (?, ?)');
    foreach ([
        'start' => $d['start'], 'rate2' => $d['rate2'],
        'neg_month' => $d['negM'], 'negotiate' => $d['neg'] ? '1' : '0', 'family' => $d['family'],
        'personal' => $d['personal'], 'scenario' => 'base', 'buffer_share' => $r['bufferShare'],
        'allowance_share' => $r['allowanceShare'], 'allowance_threshold' => $r['allowanceThreshold'],
    ] as $k => $v) $set->execute([$k, (string)$v]);
    $ph = $pdo->prepare('INSERT INTO phases(id, name, from_m, to_m, goal, target, if_behind) VALUES (?,?,?,?,?,?,?)');
    foreach ($s['phases'] as $p) $ph->execute([$p['id'], $p['name'], $p['from'], $p['to'], $p['goal'], $p['tgt'], $p['behind']]);
    $mo = $pdo->prepare('INSERT INTO months(m, title, milestone, base_income) VALUES (?,?,?,?)');
    foreach ($s['months'] as $m) $mo->execute([$m['m'], $m['title'], $m['milestone'], $m['base_income']]);
    seed_tasks($pdo, $s);
    $pdo->commit();
}

function seed_tasks(PDO $pdo, array $s): void
{
    $t = $pdo->prepare('INSERT INTO tasks(m, sort, text) VALUES (?,?,?)');
    foreach ($s['months'] as $m) foreach ($m['tasks'] as $i => $text) $t->execute([$m['m'], $i, $text]);
}

/** Database size in bytes, for the Settings page. */
function db_size(): int
{
    return (int)val('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()');
}
