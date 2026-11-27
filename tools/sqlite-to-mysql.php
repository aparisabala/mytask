<?php
declare(strict_types=1);
/*
 * One-time move from the old SQLite file (data/steady.sqlite) to MySQL.
 * Run: php tools/sqlite-to-mysql.php [path/to/steady.sqlite]
 * Replaces everything in the MySQL database with the SQLite data, keeping ids. The SQLite file is left untouched.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; } // command line only
require __DIR__ . '/../lib/app.php';

$file = $argv[1] ?? __DIR__ . '/../data/steady.sqlite';
if (!is_file($file)) { fwrite(STDERR, "No SQLite file at $file\n"); exit(1); }
$src = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$dst = db(); // creates the MySQL database and tables if needed

$tables = ['settings', 'phases', 'months', 'tasks', 'reviews', 'entries', 'loans', 'loan_moves', 'jobs',
    'languages', 'lang_stages', 'lang_tasks', 'study_log'];
$have = array_column($src->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(), 'name');

$dst->exec('SET FOREIGN_KEY_CHECKS = 0');
$dst->beginTransaction();
try {
    foreach (array_reverse($tables) as $t) if (in_array($t, $have, true)) $dst->exec("DELETE FROM `$t`");
    foreach ($tables as $t) {
        if (!in_array($t, $have, true)) { echo str_pad($t, 12) . " not in SQLite, kept MySQL defaults\n"; continue; }
        $dstCols = array_column($dst->query("SHOW COLUMNS FROM `$t`")->fetchAll(), 'Field');
        $rows = $src->query("SELECT * FROM `$t`")->fetchAll();
        $n = 0;
        foreach ($rows as $r) {
            $r = array_intersect_key($r, array_flip($dstCols));
            if ($t === 'settings' && $r['k'] === 'schema_version') continue;
            $cols = array_keys($r);
            $dst->prepare("INSERT INTO `$t` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
                ->execute(array_values($r));
            $n++;
        }
        echo str_pad($t, 12) . " $n rows\n";
    }
    $dst->exec("INSERT INTO settings(k, v) VALUES ('schema_version', '" . SCHEMA_VERSION . "') ON DUPLICATE KEY UPDATE v = VALUES(v)");
    $dst->commit();
} catch (Throwable $e) {
    $dst->rollBack();
    $dst->exec('SET FOREIGN_KEY_CHECKS = 1');
    fwrite(STDERR, 'Stopped, nothing changed: ' . $e->getMessage() . "\n");
    exit(1);
}
$dst->exec('SET FOREIGN_KEY_CHECKS = 1');
echo "Done. The app now reads from MySQL database '" . db_config()['name'] . "'.\n";
