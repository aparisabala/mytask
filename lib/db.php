<?php
declare(strict_types=1);

/* SQLite connection, schema and first-run seed. Set STEADY_DB to use another file (tests do). */

function db_path(): string
{
    return getenv('STEADY_DB') ?: __DIR__ . '/../data/steady.sqlite';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = dirname(db_path());
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $pdo = new PDO('sqlite:' . db_path(), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    seed($pdo);
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS phases (
  id INTEGER PRIMARY KEY, name TEXT NOT NULL, from_m INTEGER NOT NULL, to_m INTEGER NOT NULL,
  goal TEXT NOT NULL, target TEXT NOT NULL, if_behind TEXT NOT NULL DEFAULT '');
CREATE TABLE IF NOT EXISTS months (
  m INTEGER PRIMARY KEY CHECK (m BETWEEN 1 AND 36), title TEXT NOT NULL,
  milestone TEXT NOT NULL, base_income REAL NOT NULL);
CREATE TABLE IF NOT EXISTS tasks (
  id INTEGER PRIMARY KEY AUTOINCREMENT, m INTEGER NOT NULL REFERENCES months(m),
  sort INTEGER NOT NULL DEFAULT 0, text TEXT NOT NULL, done INTEGER NOT NULL DEFAULT 0, done_at TEXT);
CREATE TABLE IF NOT EXISTS reviews (
  m INTEGER PRIMARY KEY REFERENCES months(m), note TEXT NOT NULL DEFAULT '',
  mood INTEGER CHECK (mood BETWEEN 1 AND 5), updated_at TEXT);
CREATE TABLE IF NOT EXISTS entries (
  id INTEGER PRIMARY KEY AUTOINCREMENT, d TEXT NOT NULL,
  kind TEXT NOT NULL CHECK (kind IN ('income','expense')), category TEXT NOT NULL,
  amount REAL NOT NULL CHECK (amount > 0), note TEXT NOT NULL DEFAULT '');
CREATE INDEX IF NOT EXISTS entries_d ON entries(d);
CREATE TABLE IF NOT EXISTS loans (
  id INTEGER PRIMARY KEY AUTOINCREMENT, lender TEXT NOT NULL, principal REAL NOT NULL CHECK (principal >= 0),
  rate REAL NOT NULL CHECK (rate >= 0), opened TEXT NOT NULL,
  relationship TEXT NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '');
CREATE TABLE IF NOT EXISTS loan_moves (
  id INTEGER PRIMARY KEY AUTOINCREMENT, loan_id INTEGER NOT NULL REFERENCES loans(id) ON DELETE CASCADE,
  d TEXT NOT NULL, kind TEXT NOT NULL CHECK (kind IN ('payment','charge')),
  amount REAL NOT NULL CHECK (amount > 0), interest REAL NOT NULL DEFAULT 0 CHECK (interest >= 0 AND interest <= amount),
  note TEXT NOT NULL DEFAULT '');
CREATE INDEX IF NOT EXISTS loan_moves_d ON loan_moves(d);
CREATE TABLE IF NOT EXISTS jobs (
  id INTEGER PRIMARY KEY AUTOINCREMENT, d TEXT NOT NULL, company TEXT NOT NULL, role TEXT NOT NULL DEFAULT '',
  channel TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'applied', rate REAL, next_step TEXT NOT NULL DEFAULT '');
SQL);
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
    $set = $pdo->prepare('INSERT OR IGNORE INTO settings(k, v) VALUES (?, ?)');
    foreach ([
        'start' => $d['start'], 'sim_debt' => $d['debt'], 'rate' => $d['rate'], 'rate2' => $d['rate2'],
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
