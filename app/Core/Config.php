<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Config - read-only access to the arrays in /config.
 *
 * Usage: Config::get('app.debug'), Config::get('database.host')
 */
final class Config
{
    /** @var array<string,array> Loaded config files, cached per request. */
    private static array $files = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

        if (!isset(self::$files[$file])) {
            $path_ = BASE_PATH . '/config/' . $file . '.php';
            self::$files[$file] = is_file($path_) ? (array) require $path_ : [];
        }

        $value = self::$files[$file];

        if ($path === null) {
            return $value;
        }

        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
