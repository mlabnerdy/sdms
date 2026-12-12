<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session - hardened session handling.
 *
 * - Cookie is HttpOnly, SameSite=Lax, and Secure when the site runs on HTTPS.
 * - Strict mode: PHP refuses session IDs it did not create (stops fixation).
 * - Idle / closed-website timeouts keep the values of the original system.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('SDMSSESSID');
        session_start();
    }

    /** Issue a fresh session ID (call right after login and on privilege change). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Fully destroy the session and its cookie (logout / timeout). */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /** One-time message shown on the next page (see views / Flash use). */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): ?array
    {
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $flash;
    }
}
