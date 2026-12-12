<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PasswordPolicy - one rule set for every place a password is created or changed.
 *
 * Rules: at least 8 characters, at least one letter and one number, not a
 * well-known weak password, and not the same as the username.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /** Passwords that are guessed first by attackers (and default values seen in this project). */
    private const COMMON = [
        'password', 'password1', 'password123', '12345678', '123456789', '1234567890', 'qwerty123',
        'admin123', 'admin1234', 'adminako123', 'teacher123', 'staff123', 'school123', 'iloveyou1',
    ];

    /** @return string|null error message, or null when the password is acceptable */
    public static function check(string $password, string $username = ''): ?string
    {
        if (strlen($password) < self::MIN_LENGTH) {
            return 'Password must be at least ' . self::MIN_LENGTH . ' characters.';
        }

        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one letter and one number.';
        }

        if (in_array(strtolower($password), self::COMMON, true)) {
            return 'That password is too common. Please choose a different one.';
        }

        if ($username !== '' && strcasecmp($password, $username) === 0) {
            return 'Password must not be the same as the username.';
        }

        return null;
    }
}
