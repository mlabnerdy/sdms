<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Auth - login, logout, timeouts, role checks and login throttling.
 *
 * Session keys (names unchanged from the original system):
 *   user_id, full_name, role, last_activity, closed_at
 */
final class Auth
{
    // ------------------------------------------------------------------
    // Who is logged in?
    // ------------------------------------------------------------------

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function role(): string
    {
        return trim((string) ($_SESSION['role'] ?? ''));
    }

    public static function is(string ...$roles): bool
    {
        foreach ($roles as $role) {
            if (strcasecmp(self::role(), $role) === 0) {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------------
    // Guards
    // ------------------------------------------------------------------

    /** Redirect to the login page unless the visitor has a live session. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('login.php');
        }

        $now = time();

        // Session stolen and replayed from another browser? The login binds it to the browser.
        $fingerprint = self::fingerprint();
        if (isset($_SESSION['fp']) && !hash_equals((string) $_SESSION['fp'], $fingerprint)) {
            Logger::warning('Session rejected (browser changed)');
            self::expire();
        }

        // Hard limit: nobody stays signed in longer than the absolute lifetime.
        if (isset($_SESSION['login_at'])
            && ($now - (int) $_SESSION['login_at']) >= (int) Config::get('app.session_absolute_timeout')) {
            self::expire();
        }

        // Website was closed for too long.
        if (isset($_SESSION['closed_at'])
            && ($now - (int) $_SESSION['closed_at']) >= (int) Config::get('app.session_closed_timeout')) {
            self::expire();
        }

        // Inactive for too long.
        if (isset($_SESSION['last_activity'])
            && ($now - (int) $_SESSION['last_activity']) >= (int) Config::get('app.session_idle_timeout')) {
            self::expire();
        }

        // Always show the CURRENT name and role: an administrator may have edited this
        // person (or removed the account) since the session started.
        $current = Database::one('SELECT full_name, username, role FROM users WHERE id = ? LIMIT 1', [self::id()]);

        if ($current === null) {
            self::expire();   // account no longer exists
        }

        $_SESSION['full_name'] = $current['full_name'];
        $_SESSION['username']  = $current['username'];
        $_SESSION['role']      = $current['role'];

        $_SESSION['last_activity'] = $now;
        unset($_SESSION['closed_at']);
    }

    /** Require one of the given roles, otherwise answer HTTP 403. */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();

        if (!self::is(...$roles)) {
            Logger::warning('Access denied (role)', ['role' => self::role(), 'uri' => $_SERVER['REQUEST_URI'] ?? '']);
            ErrorHandler::render(403, 'Access denied', 'You do not have permission to open this page.');
            exit;
        }
    }

    /** Short hash of the browser identity (User-Agent). Not a secret, only a tamper check. */
    private static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    private static function expire(): never
    {
        Session::destroy();
        redirect('login.php?timeout=1');
    }

    // ------------------------------------------------------------------
    // Login / logout
    // ------------------------------------------------------------------

    /**
     * Try to log in. Returns null on success or an error message.
     * The message is deliberately the same for "unknown user" and "wrong
     * password" so usernames cannot be discovered.
     */
    public static function attempt(string $username, string $password): ?string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if (self::isLockedOut($username, $ip)) {
            Logger::audit('Login blocked (too many attempts)', ['username' => $username]);
            return 'Too many failed attempts. Please wait a few minutes and try again.';
        }

        $user = Database::one('SELECT id, full_name, username, password, role FROM users WHERE username = ? LIMIT 1', [$username]);

        // Always run a hash check so timing does not reveal whether the user exists.
        $hash  = $user['password'] ?? '$2y$10$usesomesillystringforsaltuYqk6ZfIeRZ8Sg5s4y6M1xW1nQf0u';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            self::recordFailure($username, $ip);
            Logger::audit('Login failed', ['username' => $username]);
            return 'Invalid username or password.';
        }

        // Upgrade old hashes transparently.
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
        }

        Session::regenerate(); // new ID after authentication (prevents session fixation)

        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['full_name']     = $user['full_name'];
        $_SESSION['role']          = $user['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['login_at']      = time();
        $_SESSION['fp']            = self::fingerprint();
        $_SESSION['username']      = $user['username'];

        self::clearFailures($username, $ip);
        Logger::audit('Login success', ['username' => $username]);

        return null;
    }

    public static function logout(): void
    {
        Logger::audit('Logout');
        Session::destroy();
    }

    // ------------------------------------------------------------------
    // Throttling (table: login_attempts, see database/migrations)
    // ------------------------------------------------------------------

    private static function isLockedOut(string $username, string $ip): bool
    {
        try {
            $count = (int) Database::value(
                'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip_address = ? AND attempted_at > (NOW() - INTERVAL ? SECOND)',
                [$username, $ip, (int) Config::get('app.login_window')]
            );
            return $count >= (int) Config::get('app.login_max_attempts');
        } catch (\Throwable $e) {
            // Migration not applied yet: log it and let the login continue.
            Logger::warning('login_attempts table unavailable', ['reason' => $e->getMessage()]);
            return false;
        }
    }

    private static function recordFailure(string $username, string $ip): void
    {
        try {
            Database::execute('INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)', [mb_substr($username, 0, 80), $ip]);
        } catch (\Throwable $e) {
            Logger::warning('Could not record failed login', ['reason' => $e->getMessage()]);
        }
    }

    private static function clearFailures(string $username, string $ip): void
    {
        try {
            Database::execute('DELETE FROM login_attempts WHERE username = ? AND ip_address = ?', [$username, $ip]);
            // housekeeping: forget attempts older than one day
            Database::execute('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        } catch (\Throwable $e) {
            // Non-critical.
        }
    }
}
