# Architecture

## Request life-cycle

```
browser ─► public/index.php ─► app/bootstrap.php ─► routes/web.php ─► Router::dispatch()
                                   │                                     │
                                   │ constants, autoload, helpers,       ├─ login / role check (Auth)
                                   │ error handler, security headers,    ├─ CSRF check on POST (Csrf)
                                   │ session, $pdo                       ├─ audit log line (Logger)
                                   ▼                                     └─ Controller method  OR  page script
                                                                                  │
                                                      Repository (SQL) ◄──────────┤
                                                      View (HTML) ◄───────────────┘
```

## Layers

| Layer | Folder | Rule |
|---|---|---|
| Entry | `public/` | No logic. Loads bootstrap and the router. |
| Routing & access | `routes/web.php` | Every URL and its allowed roles are declared here. |
| Controllers | `app/Controllers` | Read the request, call repositories, choose a view. No SQL, no HTML. |
| Repositories | `app/Repositories` | All SQL for a feature. Always prepared statements. |
| Views | `views/` | HTML only; every value goes through `e()`. |
| Core | `app/Core` | Reusable infrastructure with no feature knowledge. |
| Modules | `app/Modules` | Page scripts that still mix request handling + HTML (see ROADMAP). |

## Refactored vs. relocated

- **Fully refactored to Controller + Repository + View:** login/logout, session endpoints,
  dashboard, uploaded-file serving, theme loading.
- **Relocated into modules, hardened centrally, not yet split:** Students, Teachers, Staff,
  Documents, Information, Transparency, Bulletin, Calendar, School Years, Account, Theme editor, Reports.
  They run unchanged logic behind the new router, so they automatically get CSRF, role
  enforcement, hardened sessions, safe uploads and logging.

## URLs

All old URLs (`students.php`, `student_view.php?id=2` …) still work: links, bookmarks and
form actions did not change. Uploaded files are still addressed as `uploads/<folder>/<file>`
but are now streamed by `FileController` to logged-in users only.

## Names, login accounts and the Bulletin Board (how they stay in sync)

- **One name, three parts.** `App\Core\PersonName` reads and validates First / Middle / Last (middle optional, "No Middle Name"
  checkbox) for every form; `views/partials/name_fields.php` draws the fields everywhere.
- **Profile ↔ login account.** A teacher or staff member can have a profile row *and* a login (`users`, linked by `user_id`).
  `App\Services\ProfileNameSync` copies the name between them inside the same database transaction as the edit
  (profile edited -> login updated; My Account edited -> profile updated). On every request `Auth::requireLogin()` also reloads
  the name and role from `users`, so a person who is already signed in sees changes immediately and a removed account is signed out.
- **Calendar → Bulletin.** `App\Repositories\CalendarRepository` creates / updates / deletes the event and its Bulletin post in one
  transaction. Posts made from events are edited and deleted in the Calendar only; date, time and place are always read from the event.
