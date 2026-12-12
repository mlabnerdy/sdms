-- =============================================================================
-- Migration 002 - Theme Settings now has only two colours
-- Run ONCE, after 001.  Back up first.
--
-- The theme editor keeps just "background_color" and "button_color". All other
-- colours are derived from those two in App\Repositories\ThemeRepository, so
-- the columns below are no longer used.
-- =============================================================================

ALTER TABLE `system_theme_settings`
  DROP COLUMN `primary_color`,
  DROP COLUMN `header_color`,
  DROP COLUMN `card_color`,
  DROP COLUMN `text_color`,
  DROP COLUMN `font_color`,
  DROP COLUMN `icon_color`,
  DROP COLUMN `border_color`;
