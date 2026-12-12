<?php
/**
 * Development helper:  php -S localhost:8000 -t public public/router.php
 * (On XAMPP/Apache this file is not used - .htaccess does the same job.)
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;           // let PHP serve the static file
}
require __DIR__ . '/index.php';
