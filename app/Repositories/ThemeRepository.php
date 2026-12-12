<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Logger;

/**
 * ThemeRepository - the site-wide look.
 *
 * Administrators choose only TWO colours (Theme Settings):
 *   - background_color : page background
 *   - button_color     : buttons, active menu pill, links and accents
 *
 * Every other colour the layout needs (cards, text, borders, header...) is
 * DERIVED from those two so the pages always stay readable - a dark
 * background automatically gets light text and darker cards.
 *
 * Storage: table system_theme_settings, single row with id = 1.
 */
final class ThemeRepository
{
    public const DEFAULT_BACKGROUND = '#f5f8fc';
    public const DEFAULT_BUTTON     = '#0d6efd';

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    /** The two colours the administrator chose (always valid #rrggbb). */
    public static function choices(): array
    {
        try {
            $row = Database::one('SELECT background_color, button_color FROM system_theme_settings WHERE id = 1 LIMIT 1');
        } catch (\Throwable $e) {
            Logger::warning('Theme table unavailable, using defaults', ['reason' => $e->getMessage()]);
            $row = null;
        }

        return [
            'background_color' => self::validHex($row['background_color'] ?? null) ?? self::DEFAULT_BACKGROUND,
            'button_color'     => self::validHex($row['button_color'] ?? null) ?? self::DEFAULT_BUTTON,
        ];
    }

    /**
     * Full colour set used by views/layouts/header.php (the key names are the
     * ones the header already expects), derived from the two choices.
     */
    public static function get(): array
    {
        $c = self::choices();

        return self::derive($c['background_color'], $c['button_color']);
    }

    /** Turn the two choices into every colour the layout uses. */
    public static function derive(string $background, string $button): array
    {
        $dark = self::luma($background) < 0.45;

        $card   = $dark ? self::mix($background, '#ffffff', 0.08) : '#ffffff';
        $text   = $dark ? '#f1f5f9' : '#172b4d';
        $border = $dark ? self::mix($background, '#ffffff', 0.18) : self::mix($background, '#1e293b', 0.12);

        return [
            'background_color' => $background,
            'button_color'     => $button,
            'primary_color'    => $button,   // menu pill, links, accents follow the button colour
            'icon_color'       => $button,
            'header_color'     => $card,
            'card_color'       => $card,
            'text_color'       => $text,
            'font_color'       => $text,
            'border_color'     => $border,
        ];
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    public static function save(string $background, string $button, int $userId): void
    {
        Database::execute(
            'INSERT INTO system_theme_settings (id, background_color, button_color, updated_by)
                  VALUES (1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE background_color = VALUES(background_color),
                                     button_color = VALUES(button_color),
                                     updated_by = VALUES(updated_by)',
            [$background, $button, $userId]
        );
    }

    // ------------------------------------------------------------------
    // Colour helpers
    // ------------------------------------------------------------------

    /** "#ABC" or "#aabbcc" -> "#aabbcc", anything else -> null. */
    public static function validHex(mixed $value): ?string
    {
        $v = strtolower(trim((string) $value));

        if (preg_match('/^#[0-9a-f]{3}$/', $v)) {
            $v = '#' . $v[1] . $v[1] . $v[2] . $v[2] . $v[3] . $v[3];
        }

        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : null;
    }

    /** Perceived brightness 0 (black) .. 1 (white). */
    public static function luma(string $hex): float
    {
        [$r, $g, $b] = self::rgb($hex);

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    }

    /** Blend $a towards $b by $ratio (0..1). */
    public static function mix(string $a, string $b, float $ratio): string
    {
        $x = self::rgb($a);
        $y = self::rgb($b);

        return sprintf(
            '#%02x%02x%02x',
            (int) round($x[0] + ($y[0] - $x[0]) * $ratio),
            (int) round($x[1] + ($y[1] - $x[1]) * $ratio),
            (int) round($x[2] + ($y[2] - $x[2]) * $ratio)
        );
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
