<?php

namespace Tests;

use App\Http\Middleware\SetBootConfig;
use App\Models\User;
use App\Services\Site\Settings;
use App\Services\Site\Users;
use App\Support\Site\SiteDb;
use Illuminate\Support\Facades\Artisan;
use PDO;

/**
 * Tests of the site app. It is written for MySQL / MariaDB, so these run against a MySQL test database
 * (SITE_TEST_DB, default "mytask_test", on the DB_HOST / DB_USERNAME of .env), not the in-memory SQLite
 * the admin tests use. The database is migrated once per run; every test starts with empty tables
 * (ids from 1 again) and the shared plan template.
 */
abstract class SiteTestCase extends TestCase
{
    private static bool $migrated = false;

    private const ENV = ['DB_CONNECTION', 'DB_DATABASE'];

    private array $savedEnv = [];

    /** Site tables with per-user rows, children first. */
    private const TABLES = ['reminder_log', 'payment_done', 'payments', 'lendings', 'transfers', 'account_balances', 'loan_moves', 'loans',
        'entries', 'accounts', 'study_log', 'lang_tasks', 'lang_stages', 'languages', 'job_applications', 'income_plan', 'reviews',
        'tasks', 'settings', 'login_attempts', 'admin_users', 'admin_user_roles', 'users'];

    public function createApplication()
    {
        foreach (self::ENV as $k) {
            $this->savedEnv[$k] = getenv($k);
        }
        $db = getenv('SITE_TEST_DB') ?: 'mytask_test';
        $this->setEnv(['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $db]);
        if (! self::$migrated) {
            // The app reads the database while it starts, so the database has to exist first.
            $pdo = new PDO('mysql:host='.(getenv('DB_HOST') ?: '127.0.0.1').';port='.(getenv('DB_PORT') ?: '3306'), getenv('DB_USERNAME') ?: 'root', getenv('DB_PASSWORD') ?: '');
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(SetBootConfig::class);
        if (! self::$migrated) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            self::$migrated = true;
        }
        SiteDb::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $t) {
            SiteDb::statement("TRUNCATE TABLE `$t`");
        }
        SiteDb::statement('SET FOREIGN_KEY_CHECKS = 1');
        Settings::flush();
    }

    protected function tearDown(): void
    {
        Settings::flush();
        parent::tearDown();
        $this->setEnv($this->savedEnv);
    }

    private function setEnv(array $vars): void
    {
        foreach ($vars as $k => $v) {
            if ($v === false || $v === null) {
                putenv($k);
                unset($_ENV[$k], $_SERVER[$k]);
            } else {
                putenv("$k=$v");
                $_ENV[$k] = $_SERVER[$k] = $v;
            }
        }
    }

    /**
     * Signs in a new account. Its plan is set to start in January 2027 (as the old app's plan did),
     * so the dates in these tests fall in fixed plan months.
     */
    protected function signIn(string $email = 'tester@example.com', string $name = 'Tester'): User
    {
        $user = Users::create($name, $email, 'tester password');
        $this->actingAs($user, 'web');
        set_setting('start', '2027-01');
        SiteDb::update("UPDATE languages SET start = '2027-01' WHERE user_id = ?", [$user->id]);

        return $user;
    }

    /**
     * New accounts start empty. Tests that need something to work with add the original sample plan here:
     * a task list for every month (from seed.json) and the Chinese course, on the January 2027 timeline.
     */
    protected function samplePlan(): void
    {
        $rows = [];
        foreach (\App\Services\Site\Install::seedData()['months'] as $m) {
            foreach ($m['tasks'] as $i => $text) {
                $rows[] = ['user_id' => uid(), 'm' => $m['m'], 'sort' => $i, 'text' => $text];
            }
        }
        SiteDb::table('tasks')->insert($rows);
        \App\Services\Site\Languages::create('chinese', '', '2027-01', 30);
    }

    /**
     * Saves through a site PX endpoint ("money.entry.store" → route site.money.entry.store) and returns the
     * message shown afterwards as [text, 'ok'|'err']: success → the toast; noUpdate → the alert title;
     * validation errors → the first one.
     *
     * @return array{0: string, 1: string}
     */
    protected function act(string $route, array $fields): array
    {
        $json = $this->pxJson($route, $fields);
        $text = fn (string $html): string => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
        if (($json['success'] ?? false) === true) {
            return [$text((string) ($json['data']['extraData']['inflate'] ?? '')), 'ok'];
        }
        if (isset($json['errors'])) {
            $first = array_values((array) $json['errors'])[0] ?? [''];

            return [$text((string) (is_array($first) ? ($first[0] ?? '') : $first)), 'err'];
        }

        return [$text((string) ($json['title'] ?? '')), 'err'];
    }

    /**
     * Posts to a site PX endpoint the way PX does (jQuery ajax, from the page in $headers['Referer'] when given)
     * and returns its JSON envelope.
     *
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    protected function pxJson(string $route, array $fields, array $headers = []): array
    {
        session()->forget('flash');
        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'] + $headers)
            ->post(route('site.'.$route), $fields);
        $this->flushHeaders(); // the next request in the test is a plain one again
        $response->assertOk();
        Settings::flush();

        return (array) $response->json();
    }

    /** True when posting the form was refused with a message. */
    protected function refused(string $route, array $fields): bool
    {
        return $this->act($route, $fields)[1] === 'err';
    }

    protected function val(string $sql, array $bindings = [])
    {
        return SiteDb::scalar($sql, $bindings);
    }
}
