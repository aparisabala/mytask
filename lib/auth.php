<?php
declare(strict_types=1);

/*
 * Sign-in. Every page needs a signed-in user; with no users yet, the first visit creates the first account.
 * Passwords are stored with password_hash(). After LOGIN_MAX_FAILS wrong tries from one IP address,
 * sign-in from that address is blocked for LOGIN_LOCK_MIN minutes. Sessions end after SESSION_IDLE_DAYS idle.
 * All users share the same plan data.
 */

const LOGIN_MAX_FAILS = 5;
const LOGIN_LOCK_MIN = 15;
const SESSION_IDLE_DAYS = 7;
const PASSWORD_MIN = 8;

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    session_name('steadyground');
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function user_count(): int { return (int)val('SELECT COUNT(*) FROM users'); }

/** The signed-in user, or null. Ends the session after SESSION_IDLE_DAYS without a visit. */
function current_user(): ?array
{
    $id = (int)($_SESSION['uid'] ?? 0);
    if (!$id) return null;
    if (time() - (int)($_SESSION['seen'] ?? 0) > SESSION_IDLE_DAYS * 86400) { logout(); return null; }
    $u = one('SELECT id, name, email FROM users WHERE id = ?', [$id]);
    if (!$u) { logout(); return null; }
    $_SESSION['seen'] = time();
    return $u;
}

/** Validated new account. Returns its id. */
function create_user(string $name, string $email, string $password): int
{
    $name = trim($name);
    $email = strtolower(trim($email));
    if ($name === '' || mb_strlen($name) > 80) throw new InvalidArgumentException('Please enter your name.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new InvalidArgumentException('Please enter a valid email address.');
    check_password($password);
    if (one('SELECT id FROM users WHERE email = ?', [$email])) throw new InvalidArgumentException('There is already an account with that email.');
    q('INSERT INTO users(name, email, password_hash, created_at) VALUES (?, ?, ?, NOW())', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}

function check_password(string $password): void
{
    if (mb_strlen($password) < PASSWORD_MIN) throw new InvalidArgumentException('Use a password of at least ' . PASSWORD_MIN . ' characters.');
    if (strlen($password) > 200) throw new InvalidArgumentException('That password is too long.');
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45); }

/** Minutes until sign-in is allowed again from this IP, or 0. */
function login_locked_minutes(string $ip): int
{
    $row = one('SELECT COUNT(*) n, MAX(at) last FROM login_attempts WHERE ip = ? AND at > NOW() - INTERVAL ' . LOGIN_LOCK_MIN . ' MINUTE', [$ip]);
    if ((int)$row['n'] < LOGIN_MAX_FAILS) return 0;
    return max(1, LOGIN_LOCK_MIN - intdiv(time() - strtotime((string)$row['last']), 60));
}

/** Checks email and password. Returns the user, or throws with a message that doesn't reveal which part was wrong. */
function attempt_login(string $email, string $password, string $ip): array
{
    if ($mins = login_locked_minutes($ip)) throw new InvalidArgumentException("Too many wrong tries. Try again in $mins minute" . ($mins === 1 ? '' : 's') . '.');
    $u = one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    // Verify against a dummy hash for unknown emails so both cases take the same time.
    $ok = password_verify($password, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$u || !$ok) {
        q('INSERT INTO login_attempts(ip, at) VALUES (?, NOW())', [$ip]);
        $left = LOGIN_MAX_FAILS - (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > NOW() - INTERVAL ' . LOGIN_LOCK_MIN . ' MINUTE', [$ip]);
        throw new InvalidArgumentException('Email or password is wrong.' . ($left > 0 && $left <= 2 ? " $left tr" . ($left === 1 ? 'y' : 'ies') . ' left before a ' . LOGIN_LOCK_MIN . '-minute pause.' : ''));
    }
    q('DELETE FROM login_attempts WHERE ip = ? OR at < NOW() - INTERVAL 1 DAY', [$ip]);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    return $u;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['seen'] = time();
}

function logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }
}

/** Sign-in / first-account page and its form posts. Ends the request. */
function auth_page(): void
{
    $setup = user_count() === 0;
    $error = null;
    $email = '';
    $name = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = (string)($_POST['email'] ?? '');
        $name = (string)($_POST['name'] ?? '');
        try {
            if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) throw new InvalidArgumentException('The form expired. Please try again.');
            $pw = (string)($_POST['password'] ?? '');
            if ($setup) {
                if ($pw !== (string)($_POST['password2'] ?? '')) throw new InvalidArgumentException('The two passwords don’t match.');
                $id = create_user($name, $email, $pw);
                login_user(['id' => $id]);
            } else {
                login_user(attempt_login($email, $pw, client_ip()));
            }
            header('Location: ?', true, 303);
            return;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
    require __DIR__ . '/../views/auth.php';
}
