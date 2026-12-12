<?php
declare(strict_types=1);

/**
 * legacy.php - compatibility layer for page scripts that have not been
 * refactored into controllers yet.
 *
 * Every function here is a thin wrapper around the new Core classes, so
 * old and new code share ONE implementation of sessions, uploads and
 * theme loading. Delete a wrapper once nothing calls it any more.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;
use App\Core\Uploader;
use App\Repositories\ThemeRepository;

// Constants that older pages read directly.
define('SESSION_IDLE_TIMEOUT', (int) Config::get('app.session_idle_timeout'));
define('SESSION_CLOSED_TIMEOUT', (int) Config::get('app.session_closed_timeout'));

if (!function_exists('require_login')) {
    function require_login(): void { Auth::requireLogin(); }
}

if (!function_exists('destroy_user_session')) {
    function destroy_user_session(): void { Session::destroy(); }
}

if (!function_exists('upload_file')) {
    /** Old signature kept: upload_file($field, $folder, $allowedExtensions, $maxBytes). */
    function upload_file(string $field, string $directory, array $allowed, int $maxBytes = 5242880): ?string
    {
        return Uploader::store($field, trim($directory, '/'), $allowed, $maxBytes);
    }
}

if (!function_exists('delete_upload')) {
    function delete_upload(?string $path): void { Uploader::delete($path); }
}

if (!function_exists('sdms_get_global_theme')) {
    /** Used by views/layouts/header.php to colour the whole site. */
    function sdms_get_global_theme(PDO $pdo): array { return ThemeRepository::get(); }
}
