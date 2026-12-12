<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PersonName - first / middle / last name handling for every form.
 *
 *   first name  required
 *   middle name optional (empty = none; the "No Middle Name" checkbox forces none)
 *   last name   required
 *
 * The database keeps the three parts; `full_name` is a generated column
 * ("First Middle Last") that exists only for lists, search and reports.
 */
final class PersonName
{
    public const MAX_LENGTH = 100;

    /** Letters (any language), spaces, apostrophe, period, hyphen. Must start with a letter. */
    private const PATTERN = "/^[\\p{L}][\\p{L}\\p{M}\\s'’.\\-]*$/u";

    /**
     * Read the name fields from a submitted form.
     *
     * @return array{first_name:string,middle_name:?string,last_name:string,no_middle_name:bool}
     */
    public static function fromPost(array $post): array
    {
        $noMiddle = !empty($post['no_middle_name']);

        $middle = $noMiddle ? '' : self::clean($post['middle_name'] ?? '');

        return [
            'first_name'     => self::clean($post['first_name'] ?? ''),
            'middle_name'    => $middle === '' ? null : $middle,
            'last_name'      => self::clean($post['last_name'] ?? ''),
            'no_middle_name' => $noMiddle || $middle === '',
        ];
    }

    /** @return array<string,string> field => message (empty array = valid) */
    public static function errors(array $name): array
    {
        $errors = [];

        $rules = [
            'first_name'  => ['First Name',  true],
            'middle_name' => ['Middle Name', false],
            'last_name'   => ['Last Name',   true],
        ];

        foreach ($rules as $field => [$label, $required]) {
            $value = (string) ($name[$field] ?? '');

            if ($value === '') {
                if ($required) {
                    $errors[$field] = "$label is required.";
                }
                continue;
            }

            if (mb_strlen($value) > self::MAX_LENGTH) {
                $errors[$field] = "$label must be at most " . self::MAX_LENGTH . ' characters.';
            } elseif (!preg_match(self::PATTERN, $value)) {
                $errors[$field] = "$label may only contain letters, spaces, apostrophes, periods and hyphens.";
            }
        }

        return $errors;
    }

    /** First validation message, or null when the name is valid (handy inside if / elseif chains). */
    public static function firstError(array $name): ?string
    {
        return array_values(self::errors($name))[0] ?? null;
    }

    /** "First Middle Last" - the same text the generated full_name column holds. */
    public static function join(?string $first, ?string $middle, ?string $last): string
    {
        return trim(implode(' ', array_filter(
            [trim((string) $first), trim((string) $middle), trim((string) $last)],
            static fn (string $part): bool => $part !== ''
        )));
    }

    /** Trim and collapse inner whitespace ("Juan   Carlos " -> "Juan Carlos"). */
    private static function clean(mixed $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', is_scalar($value) ? (string) $value : ''));
    }
}
