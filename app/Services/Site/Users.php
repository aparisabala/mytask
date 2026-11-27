<?php

namespace App\Services\Site;

use App\Exceptions\Site\UserError;
use App\Models\User;
use App\Support\Site\SiteDb as DB;
use Illuminate\Support\Facades\Hash;

/*
 * Site accounts (the users table) and sign-in. After too many wrong tries from one IP address
 * (config site.login_max_fails), sign-in from that address is blocked for site.login_lock_min minutes.
 */
class Users
{
    public static function count(): int
    {
        return User::count();
    }

    /** Validated new account, with its own copy of the plan. Returns the user. */
    public static function create(string $name, string $email, string $password): User
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '' || mb_strlen($name) > 80) {
            throw new UserError('Please enter your name.');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new UserError('Please enter a valid email address.');
        }
        self::checkPassword($password);
        if (User::where('email', $email)->exists()) {
            throw new UserError('There is already an account with that email.');
        }
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]); // hashed by the model
        Install::seedUser((int) $user->id);

        return $user;
    }

    public static function checkPassword(string $password): void
    {
        $min = config('site.password_min');
        if (mb_strlen($password) < $min) {
            throw new UserError("Use a password of at least $min characters.");
        }
        if (strlen($password) > 200) {
            throw new UserError('That password is too long.');
        }
    }

    /** Minutes until sign-in is allowed again from this IP, or 0. */
    public static function lockedMinutes(string $ip): int
    {
        $lock = (int) config('site.login_lock_min');
        $row = DB::selectOne("SELECT COUNT(*) n, MAX(at) last FROM login_attempts WHERE ip = ? AND at > NOW() - INTERVAL $lock MINUTE", [$ip]);
        if ((int) $row['n'] < config('site.login_max_fails')) {
            return 0;
        }

        return max(1, $lock - intdiv(time() - strtotime((string) $row['last']), 60));
    }

    /** Checks email and password. Returns the user, or throws with a message that doesn't reveal which part was wrong. */
    public static function attempt(string $email, string $password, string $ip): User
    {
        $lock = (int) config('site.login_lock_min');
        if ($mins = self::lockedMinutes($ip)) {
            throw new UserError("Too many wrong tries. Try again in $mins minute".($mins === 1 ? '' : 's').'.');
        }
        $u = User::where('email', strtolower(trim($email)))->first();
        // Check against a dummy hash for unknown emails so both cases take the same time.
        $ok = Hash::check($password, $u->password ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if (! $u || ! $ok) {
            DB::insert('INSERT INTO login_attempts(ip, at) VALUES (?, NOW())', [$ip]);
            $left = config('site.login_max_fails') - (int) DB::scalar("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > NOW() - INTERVAL $lock MINUTE", [$ip]);
            throw new UserError('Email or password is wrong.'.($left > 0 && $left <= 2 ? " $left tr".($left === 1 ? 'y' : 'ies')." left before a $lock-minute pause." : ''));
        }
        DB::delete('DELETE FROM login_attempts WHERE ip = ? OR at < NOW() - INTERVAL 1 DAY', [$ip]);
        if (Hash::needsRehash($u->password)) {
            $u->forceFill(['password' => $password])->save();
        }

        return $u;
    }
}
