<?php
declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

/**
 * ErrorHandler - turns every PHP error/exception into a log entry plus a safe page.
 *
 * Visitors never see stack traces, SQL or file paths unless app.debug is true.
 */
final class ErrorHandler
{
    public static function register(): void
    {
        ini_set('display_errors', Config::get('app.debug') ? '1' : '0');
        ini_set('log_errors', '0'); // we log ourselves, see Logger
        error_reporting(E_ALL);

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false; // respects the @ operator
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);

        // Fatal errors (parse errors, memory) never reach the handlers above.
        register_shutdown_function(static function (): void {
            $err = error_get_last();
            if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                Logger::error('Fatal error: ' . $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
            }
        });
    }

    public static function handle(Throwable $e): void
    {
        Logger::error($e->getMessage(), [
            'type' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'uri'  => $_SERVER['REQUEST_URI'] ?? '',
        ]);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        if (Config::get('app.debug')) {
            echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
            return;
        }

        self::render(500, 'Something went wrong', 'The error was recorded. Please try again, or contact the administrator if it keeps happening.');
    }

    /** Render a minimal, self-contained error page (works even if the DB is down). */
    public static function render(int $status, string $title, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }

        $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        echo <<<HTML
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$status} - {$t}</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f8fc;color:#172b4d;font-family:Inter,system-ui,sans-serif}
.box{background:#fff;border:1px solid #e5eaf0;border-radius:16px;padding:40px;max-width:460px;text-align:center}
.code{font-size:44px;font-weight:700;color:#0d6efd}
a{color:#0b5ed7;font-weight:600}
</style></head><body><div class="box"><div class="code">{$status}</div><h1 style="font-size:20px">{$t}</h1>
<p style="color:#667085">{$m}</p><p><a href="index.php">Back to the dashboard</a></p></div></body></html>
HTML;
    }
}
