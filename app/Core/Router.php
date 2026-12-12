<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router - maps a request path to a controller method or a page script.
 *
 * Routes are declared in routes/web.php. URLs keep the original
 * "something.php" form, so all existing links, bookmarks and form
 * actions continue to work.
 *
 * Route options:
 *   roles  => list of roles allowed (omit = any logged-in user)
 *   public => true  : no login required (login page, health checks)
 *   csrf   => false : skip the automatic CSRF check (rare; document why)
 *   legacy => true  : handler is a page script that is still being refactored
 *   limit  => true  : POSTs on this route are rate limited per user (pages that
 *                     ask for the account password again, to stop guessing)
 */
final class Router
{
    /** @var array<string,array> */
    private array $routes = [];

    public function add(string $path, array|string $handler, array $options = []): void
    {
        $this->routes[ltrim($path, '/')] = ['handler' => $handler] + $options;
    }

    /** Pattern routes (regex) for things like uploads/{folder}/{file}. */
    private array $patterns = [];

    public function pattern(string $regex, array|string $handler, array $options = []): void
    {
        $this->patterns[$regex] = ['handler' => $handler] + $options;
    }

    public function dispatch(string $path): void
    {
        $path  = ltrim($path, '/');
        $path  = $path === '' ? 'index.php' : $path;
        $route = $this->routes[$path] ?? null;
        $args  = [];

        if ($route === null) {
            foreach ($this->patterns as $regex => $candidate) {
                if (preg_match($regex, $path, $m)) {
                    $route = $candidate;
                    $args  = array_slice($m, 1);
                    break;
                }
            }
        }

        if ($route === null) {
            ErrorHandler::render(404, 'Page not found', 'The page you asked for does not exist.');
            return;
        }

        // The menu in views/layouts/header.php reads PHP_SELF to mark the active page.
        $_SERVER['PHP_SELF'] = '/' . $path;

        // 1. Authentication + authorisation
        if (empty($route['public'])) {
            if (!empty($route['roles'])) {
                Auth::requireRole(...$route['roles']);
            } else {
                Auth::requireLogin();
            }
        }

        // 2. CSRF for every state-changing request, plus an audit trail entry
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($route['csrf'] ?? true) {
                Csrf::enforce();
            }

            // Password-confirmation screens: max 10 attempts per user per 15 minutes
            if (!empty($route['limit']) && !RateLimiter::hit('reauth:' . Auth::id() . ':' . $path, 10, 900)) {
                Logger::warning('Rate limit reached', ['route' => $path]);
                ErrorHandler::render(429, 'Too many attempts', 'Please wait a few minutes before trying again.');
                exit;
            }

            // Login has its own, more detailed audit lines (see Auth::attempt).
            if ($path !== 'login.php') {
                Logger::audit('POST ' . $path, ['query' => $_SERVER['QUERY_STRING'] ?? '']);
            }
        }

        // 3. Run the handler
        $handler = $route['handler'];

        if (is_array($handler)) {                    // [Controller::class, 'method']
            [$class, $method] = $handler;
            (new $class())->$method(...$args);
            return;
        }

        $this->runScript($handler, !empty($route['legacy']));   // page script path
    }

    /** Include a page script from app/Modules, adding CSRF fields to its forms. */
    private function runScript(string $relative, bool $legacy): void
    {
        $file = BASE_PATH . '/app/Modules/' . $relative;

        if (!is_file($file)) {
            throw new \RuntimeException("Page script missing: $relative");
        }

        if ($legacy) {
            ob_start([Csrf::class, 'injectIntoForms']);
        }

        // Page scripts run in the global scope (they expect $pdo, $pageTitle...).
        (static function (string $__file): void {
            global $pdo;
            require $__file;
        })($file);

        if ($legacy && ob_get_level() > 0) {
            ob_end_flush();
        }
    }
}
