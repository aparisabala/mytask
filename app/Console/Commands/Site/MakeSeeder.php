<?php

namespace App\Console\Commands\Site;

use App\Models\User;
use App\Support\Site\PlanSnapshot;
use Illuminate\Console\Command;

/**
 * Writes a seeder with one site user's account and all their plan data, to load it into a fresh database later:
 *
 *   php artisan site:make-seeder arianbala56@gmail.com ParisBalaSeeder
 *   php artisan migrate:fresh --seed                       (empty: no site users)
 *   php artisan db:seed --class=ParisBalaSeeder            (that user and their plan back)
 */
class MakeSeeder extends Command
{
    protected $signature = 'site:make-seeder
        {email : the site user to save}
        {class : the seeder class name, e.g. ParisBalaSeeder}
        {--path= : folder to write it to (default database/seeders)}';

    protected $description = 'Save one site user and their plan data as a seeder';

    public function handle(): int
    {
        $class = (string) $this->argument('class');
        if (! preg_match('/^[A-Z][A-Za-z0-9]*Seeder$/', $class)) {
            $this->error('Use a class name like ParisBalaSeeder (letters and digits, ending in Seeder).');

            return self::FAILURE;
        }
        $user = User::where('email', strtolower(trim((string) $this->argument('email'))))->first();
        if (! $user) {
            $this->error('No site user with that email.');

            return self::FAILURE;
        }
        $snapshot = PlanSnapshot::export($user);
        $data = $this->export($snapshot);
        $email = $user->email;
        $today = date('Y-m-d');
        $php = <<<PHP
<?php

namespace Database\Seeders;

use App\Support\Site\PlanSnapshot;
use Illuminate\Database\Seeder;

/**
 * {$user->name} ($email) and their Anchor Plan data, saved on $today with
 * `php artisan site:make-seeder $email $class`.
 *
 * Load it with: php artisan db:seed --class=$class
 * The user is created if missing (same email, name and password); their plan data is replaced by this.
 */
class $class extends Seeder
{
    public function run(): void
    {
        PlanSnapshot::restore(self::DATA);
    }

    private const DATA = $data;
}

PHP;
        $dir = rtrim((string) ($this->option('path') ?: database_path('seeders')), '/\\');
        $file = "$dir/$class.php";
        file_put_contents($file, $php);
        $rows = array_sum(array_map('count', $snapshot['tables']));
        $this->info("Saved {$user->name} and $rows rows to $file");

        return self::SUCCESS;
    }

    /** var_export with short arrays, indented for a class constant. */
    private function export(array $value): string
    {
        $out = var_export($value, true);
        $out = preg_replace(['/\barray \(/', '/^(\s*)\),?$/m', '/=>\s*\n\s*\[/'], ['[', '$1],', '=> ['], $out);
        $out = rtrim(rtrim($out), ',');

        return str_replace("\n", "\n    ", $out);
    }
}
