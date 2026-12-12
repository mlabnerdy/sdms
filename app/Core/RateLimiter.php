<?php
declare(strict_types=1);

namespace App\Core;

/**
 * RateLimiter - counts hits per key inside a time window (table login_attempts).
 *
 * Used to slow down password guessing on the screens that ask the user to
 * re-enter their password (delete, export, backup, account changes).
 */
final class RateLimiter
{
    /** Record one hit and return true while the key is still under the limit. */
    public static function hit(string $key, int $maxHits, int $windowSeconds): bool
    {
        try {
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $key = mb_substr($key, 0, 80);

            $count = (int) Database::value(
                'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip_address = ? AND attempted_at > (NOW() - INTERVAL ? SECOND)',
                [$key, $ip, $windowSeconds]
            );

            if ($count >= $maxHits) {
                return false;
            }

            Database::execute('INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)', [$key, $ip]);
            return true;
        } catch (\Throwable $e) {
            Logger::warning('Rate limiter unavailable', ['reason' => $e->getMessage()]);
            return true; // never lock everybody out because of a missing table
        }
    }
}
