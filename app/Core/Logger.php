<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Logger - one line per event, written to storage/logs/app-YYYY-MM-DD.log.
 *
 * Levels: error, warning, info, audit.
 * "audit" is for security-relevant actions (login, logout, deletions...).
 * Never pass passwords or tokens in $context.
 */
final class Logger
{
    public static function error(string $message, array $context = []): void   { self::write('ERROR', $message, $context); }
    public static function warning(string $message, array $context = []): void { self::write('WARNING', $message, $context); }
    public static function info(string $message, array $context = []): void    { self::write('INFO', $message, $context); }
    public static function audit(string $message, array $context = []): void   { self::write('AUDIT', $message, $context); }

    private static function write(string $level, string $message, array $context): void
    {
        $dir = BASE_PATH . '/storage/logs';

        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            // Last resort: PHP's own error log. Never break the request over logging.
            error_log("[SDMS][$level] $message");
            return;
        }

        $context += [
            'user_id' => $_SESSION['user_id'] ?? null,
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        ];

        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );

        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
