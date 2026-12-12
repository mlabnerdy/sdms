<?php
declare(strict_types=1);

/**
 * bootstrap.php - runs at the start of EVERY request (called from public/index.php).
 *
 * Order matters:
 *   1. constants + autoloader      4. security headers
 *   2. helper functions            5. session
 *   3. error handling + logging    6. database + legacy compatibility
 */

define('BASE_PATH', dirname(__DIR__));

// 1. Autoloader: App\Core\Auth  ->  app/Core/Auth.php
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// 2. Global helpers (e(), redirect(), csrf_field() ...)
require BASE_PATH . '/app/helpers.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\Session;

// 3. Errors are logged, never shown to visitors (unless app.debug = true)
ErrorHandler::register();
date_default_timezone_set('Asia/Manila');

// 4. Security headers sent with every response
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "font-src 'self' https://cdn.jsdelivr.net data:; "
    . "img-src 'self' data: blob:; "
    . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
// Pages contain personal data: do not let the browser cache them after logout.
header('Cache-Control: no-store, max-age=0');

// 5. Session (hardened cookie, see Core/Session)
Session::start();

// 6. Database + backwards-compatible globals for page scripts not yet refactored
$pdo = Database::pdo();
require BASE_PATH . '/app/Support/legacy.php';
