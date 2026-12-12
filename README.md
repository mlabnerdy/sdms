# School Data Management System

Native PHP 8.1+ · MySQL/MariaDB · Bootstrap 5 — restructured, hardened and documented.

## Install (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\School-Data-Management`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Database
   - **New install:** in phpMyAdmin create `school_data_management`, then import `database/school_data_management.sql`.
   - **You already have the database:** back it up, then run `database/migrations/001_integrity_and_security.sql` and then `002_theme_two_colors.sql` and `003_split_names_and_calendar_bulletin.sql` (once each, in that order).
4. Database credentials are in `config/database.php` (unchanged from your old `config.php`).
5. Open **http://localhost/School-Data-Management/** and sign in with your existing account.

Requirements: Apache `mod_rewrite` enabled and `AllowOverride All` (both are the XAMPP defaults);
PHP extensions `pdo_mysql`, `mbstring`, `fileinfo`, `zip` (all in XAMPP).

## Folder map — "where does everything live?"

```
School-Data-Management/
├── public/                 ← the ONLY folder the browser can reach
│   ├── index.php           front controller: every request starts here
│   ├── assets/             css, js, logos (moved unchanged)
│   └── router.php          dev helper for `php -S`
├── app/
│   ├── bootstrap.php       runs on every request (session, errors, headers, DB)
│   ├── helpers.php         e(), redirect(), csrf_field(), request_path(), base_url()
│   ├── Core/               framework-level classes (see below)
│   ├── Controllers/        Auth, Dashboard, Session, File
│   ├── Repositories/       all SQL for a feature (Dashboard, Theme)
│   ├── Modules/            page scripts per feature (Students, Teachers, Staff, ...)
│   └── Support/legacy.php  compatibility wrappers for page scripts not yet refactored
├── views/
│   ├── layouts/            header.php + footer.php  (markup unchanged)
│   ├── auth/login.php      login page
│   └── dashboard/          dashboard page + partials
├── routes/web.php         URL → handler → allowed roles (single source of truth)
├── config/                 database.php (credentials), app.php (settings)
├── storage/                logs/ and uploads/  (NOT web-accessible)
├── database/               full dump + migrations/
└── docs/                   ARCHITECTURE, SECURITY, DATABASE, UI, ROADMAP
```

`app/Core`: `Config` · `Database` (PDO, prepared statements only) · `Session` · `Auth` · `Csrf` ·
`Role` · `Validator` · `Uploader` · `Router` · `View` · `Logger` · `ErrorHandler`.

## Logs

`storage/logs/app-YYYY-MM-DD.log` — errors, warnings and an **AUDIT** trail (logins, failed logins,
lock-outs, every POST, deletions). Set `'debug' => true` in `config/app.php` on a dev machine only.

## Developer quick start (no XAMPP)

```
php -S localhost:8000 -t public public/router.php
```

Theme Settings has two options only (background + button color); see `docs/UI.md`.
See `docs/` for details and for what is still planned (`docs/ROADMAP.md`).
