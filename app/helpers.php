<?php
declare(strict_types=1);

/**
 * Global helper functions used by views and page scripts.
 * Keep this file tiny - real logic belongs in app/Core.
 */

use App\Core\Csrf;

if (!function_exists('e')) {
    /** Escape a value for safe output inside HTML. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('request_path')) {
    /**
     * Path of the current request relative to the project root,
     * e.g. "/School-Data-Management/students.php?x=1" -> "students.php".
     */
    function request_path(): string
    {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = rawurldecode($path);

        // Works whether the site is opened via /public/ or via the project root.
        // (PHP's built-in dev server reports the requested file as SCRIPT_NAME, so
        // only trust it when it really is the front controller.)
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $bases = [];

        if (basename($scriptName) === 'index.php') {
            $script = rtrim(dirname($scriptName), '/');
            $bases  = [$script, rtrim(dirname($script), '/')];
        }

        foreach ($bases as $base) {
            if ($base !== '' && str_starts_with($path, $base . '/')) {
                return ltrim(substr($path, strlen($base)), '/');
            }
        }

        return ltrim($path, '/');
    }
}

if (!function_exists('base_url')) {
    /**
     * URL prefix of the site as the browser sees it, e.g. "/School-Data-Management/".
     * Needed so redirects work from nested URLs such as uploads/student/x.jpg.
     */
    function base_url(): string
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $rel  = request_path();

        if ($rel === '') {
            return rtrim($path, '/') . '/';      // site root, e.g. "/School-Data-Management/"
        }

        return str_ends_with($path, $rel)
            ? substr($path, 0, strlen($path) - strlen($rel))
            : '/';
    }
}

if (!function_exists('redirect')) {
    /** Send a redirect and stop. Only relative, same-site targets are allowed. */
    function redirect(string $url): never
    {
        // Block "//evil.com" and "https://evil.com" style targets.
        if (preg_match('~^(?:[a-z][a-z0-9+.\-]*:|//)~i', $url)) {
            $url = 'index.php';
        }

        header('Location: ' . base_url() . ltrim($url, '/'));
        exit;
    }
}

if (!function_exists('csrf_field')) {
    /** Hidden input with the CSRF token. Put inside every POST form. */
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('old')) {
    /** Previously submitted value (for re-filling forms after an error). */
    function old(string $key, string $default = ''): string
    {
        return e($_POST[$key] ?? $default);
    }
}
