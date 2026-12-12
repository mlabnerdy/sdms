# Security review

## Fixed in this version

| # | Finding in the original code | Fix |
|---|---|---|
| 1 | **No CSRF protection** outside the bulletin, calendar and theme pages — i.e. on the student/teacher/staff, information, transparency, school-year, account, export and backup forms. | `Csrf` token checked automatically for every POST in `Router`; `csrf_field()` in new views; tokens injected into old forms; tokens required on `delete_document.php`. |
| 2 | **Broken access control:** `staff*.php`, `teacher*.php`, `delete_*.php`, `bulletin_*` only hid the menu link — any logged-in Teacher could open them by URL. | Roles enforced per route in `routes/web.php` (HTTP 403 + log line). |
| 3 | **Session fixation:** session ID not renewed at login. | `session_regenerate_id(true)` after successful login. |
| 4 | **Weak session cookie** (no HttpOnly/SameSite/Secure). | HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, own cookie name. |
| 5 | **No brute-force protection** on login. | 5 failed attempts per username+IP → 15 min lock (`login_attempts` table). |
| 6 | **Username enumeration** via timing/messages. | Same message and a dummy hash check for unknown users. |
| 7 | **Logout** only `session_destroy()` (cookie stayed). | Session and cookie fully cleared; audit line. |
| 8 | **Uploads:** extension-only check; files directly web-accessible and executable-adjacent in `/uploads`. | Real MIME check (`finfo`) must match extension; files stored in `storage/uploads` outside the web root, random names, served only after login with `nosniff`. |
| 9 | **Path handling:** `unlink()` on paths built from DB values in several pages. | All deletions go through `Uploader::delete()` which only accepts `uploads/<known folder>/<safe name>`. |
| 10 | **Open redirect** in `delete_document.php?return=` (`//evil.com` passed the filter). | Whitelist pattern (local `page.php?query` only); global `redirect()` also blocks absolute URLs. |
| 11 | **State-changing GET** (`delete_document.php`). | Needs the CSRF token in the link. |
| 12 | **Public password-hash scripts** `hash.php` / `generate.php` (one printed the hash of a real-looking password). | Removed. **Change the password that was in `hash.php` if it is in use.** |
| 13 | **`.git` folder shipped inside the project** (contains history and, potentially, credentials). | Not included. Never deploy `.git` into a web root. |
| 14 | `display_errors`/raw DB errors possible. | Central error handler: logged, generic page for visitors. |
| 15 | No security headers; pages cacheable after logout. | CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, `Cache-Control: no-store`. |
| 16 | Config, SQL dump, source reachable by URL. | Only `public/` is served; `storage/`, `config/`, `app/`, `database/` are outside it (+ `.htaccess` deny rules). |

## Added in the second hardening pass (data protection)

| # | Measure | Where |
|---|---|---|
| 17 | **Role-based file access.** Staff photos open for Administrator only, teacher photos for Administrator + Staff; a document follows its owner (student: all roles, teacher: Administrator + Staff, staff: Administrator). Opening a personal file is written to the audit log. | `FileController` |
| 18 | **Password policy** for every new or changed password: 8+ characters, a letter and a number, not a common password (`admin123`, `password1` ...), not the username. | `Core/PasswordPolicy`, `Account/edit.php` |
| 19 | **Rate limiting** on every screen that asks for the account password again (delete student/teacher/staff/information/transparency, export, backup, account changes): 10 attempts per user per 15 minutes, then HTTP 429. | `Core/RateLimiter`, `routes/web.php` (`'limit' => true`) |
| 20 | **Session binding and hard lifetime.** A session is tied to the browser that logged in (a stolen cookie replayed from another browser is rejected) and ends after 8 hours even when active. | `Core/Auth`, `config/app.php` |
| 21 | **Password re-entry to delete board items** (Information, Transparency), like deleting a person. | `Modules/*/delete.php` |
| 22 | **Drafts / archived items hidden** from non-administrators on the Transparency and Information detail pages (they were reachable by id). | `Modules/*/view.php` |
| 23 | **No database details shown to users.** Save errors are logged and replaced by a generic message. | `Modules/Transparency/form.php`, `Information/form.php` |
| 24 | HSTS header when the site runs on HTTPS. | `bootstrap.php` |
| 25 | **Optional least-privilege MySQL account** script (`database/create_app_user.sql`). The app still connects with the credentials in `config/database.php`, unchanged. | `database/` |

Notes: spreadsheet exports write text cells (`inlineStr`), so spreadsheet formula injection does not apply.
Changing the same session for a user whose password was just reset is not forced (sessions are PHP files, not DB rows);
the 10-minute idle timeout and 8-hour limit bound the exposure.

## Already good (kept)

- Queries already used PDO prepared statements (no concatenated user input found).
- Output is escaped with `e()` throughout.
- Passwords use `password_hash` / `password_verify` (now auto-rehashed when needed).
- Delete, export and backup already required re-entering the account password.

## Decisions you may want to review

- **Delete permissions:** deleting students/documents is limited to Administrator + Staff
  (previously any logged-in user). Teachers are limited to Administrator + Staff; Staff pages to Administrator —
  exactly what the menu already implied.
- **Logout is a GET link** (the menu in `header.php` must stay unchanged). It only ends the session.
- **CSP allows `'unsafe-inline'`** because existing pages use inline scripts/styles. Tightening it
  requires moving those to files (ROADMAP).
- Database credentials were **not changed**: `root` with an empty password is only acceptable on a
  local XAMPP machine. Create a dedicated MySQL user before any real deployment.
