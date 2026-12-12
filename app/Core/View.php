<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View - renders a PHP template from /views with its own variable scope.
 */
final class View
{
    public static function render(string $template, array $data = []): void
    {
        $file = BASE_PATH . '/views/' . $template . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }

        // Each template sees only the variables passed in.
        (static function (string $__file, array $__data): void {
            global $pdo;                      // header.php (layout) still reads $pdo
            extract($__data, EXTR_SKIP);
            require $__file;
        })($file, $data);
    }
}
