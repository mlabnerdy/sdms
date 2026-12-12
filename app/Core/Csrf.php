<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Csrf - synchroniser-token protection for every state-changing request.
 *
 * Forms include csrf_field(); AJAX calls send the X-CSRF-Token header.
 * The check runs automatically for all POST requests in bootstrap.php.
 */
final class Csrf
{
    public const FIELD = 'csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function isValid(): bool
    {
        $sent  = (string) ($_POST[self::FIELD] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $saved = (string) ($_SESSION['_csrf'] ?? '');

        return $saved !== '' && $sent !== '' && hash_equals($saved, $sent);
    }

    /** Stop the request with HTTP 419 when the token is missing or wrong. */
    public static function enforce(): void
    {
        if (self::isValid()) {
            return;
        }

        Logger::warning('CSRF token rejected', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
        ErrorHandler::render(419, 'Page expired', 'Your form session expired. Go back, refresh the page, and try again.');
        exit;
    }

    /**
     * Output filter for pages that still build their own <form> tags:
     * adds the hidden token to every POST form that does not have one.
     */
    public static function injectIntoForms(string $html): string
    {
        $field = self::field();

        return (string) preg_replace_callback(
            '~<form\b[^>]*\bmethod\s*=\s*["\']?post["\']?[^>]*>~i',
            static function (array $m) use ($field): string {
                return $m[0] . $field;
            },
            $html
        );
    }
}
