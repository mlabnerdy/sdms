# UI design system

Everything visual comes from **one stylesheet: `public/assets/css/theme.css`**
(loaded on every page by `views/layouts/header.php`, before the page-specific files).

## Theme Settings = two colours

Administrator → *Theme Settings* has only:

| Setting | Used for |
|---|---|
| **Background color** | page background |
| **Button color** | buttons, active menu pill, links, highlights, tinted chips |

All other colours (cards, text, borders, header, table stripes, tints, hover states)
are **derived** from those two in `App\Repositories\ThemeRepository::derive()`.
A dark background automatically produces light text and darker cards.
Red/green/amber are fixed on purpose: a Delete button must always look like Delete.

## Tokens (`--ui-*`)

`--ui-accent`, `--ui-on-accent`, `--ui-bg`, `--ui-surface`, `--ui-text`, `--ui-muted`,
`--ui-border`, `--ui-tint`, `--ui-tint-soft`, `--ui-tint-border`, `--ui-radius`, `--ui-control-h` ...
Use these in any new CSS instead of literal colours.

## The five buttons

| Kind | Bootstrap class | Typical use |
|---|---|---|
| Primary | `btn btn-primary` | Save, Add, Search |
| Secondary | `btn btn-outline-secondary` | Cancel, Back, Clear, Reset |
| Soft | `btn btn-outline-primary` | View |
| Danger | `btn btn-danger` / `btn-outline-danger` | Delete |
| Small | add `btn-sm` | table row actions (34px) |

Same height (42px / 34px small), radius, font and hover on every page. The old page-specific
names (`students-add-btn`, `calendar-btn-primary`, `button-primary` ...) are mapped to these
kinds in `theme.css`, so existing markup stays consistent without edits.

## Page frame

Every page is wrapped by `<main class="container-fluid">` (max 1240px). Page wrappers no longer
set their own width or padding. New views use `.ui-page`, `.ui-page-head`, `.ui-eyebrow`,
`.ui-title`, `.ui-subtitle`, `.ui-card` (+ `-head`, `-body`, `-foot`), `.ui-grid-2`.

## Not part of the theme

The login page keeps its own school-branded design (`login.css`).

## Record pages

Student, Teacher, Staff, Information and Transparency detail pages share one layout:
header (icon, title, **one** Back and **one** Edit button) → profile/summary card → section cards
(title, subtitle, icon, two-column field grid) → documents or attachment.
Delete is available only from the list page and always asks for the account password.
Student details use `assets/css/record_view.css` (`record-*` classes); Information details use
`information_view.css`, Transparency uses `transparency_view.css`.

## Bulletin Board

`assets/css/bulletin.css` (`bb-*` classes) styles all four pages: board (search, category chips, pinned
announcement, card grid), article (hero image, meta, "More announcements"), manage (summary cards, filterable
table) and form (content card + image/publishing card with live image preview).
