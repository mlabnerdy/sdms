# Roadmap — what is finished and what comes next

## Done (this delivery)
Architecture, routing with role enforcement, hardened sessions/CSRF/uploads/errors/logging,
database integrity migration, new dashboard (Controller + Repository + View), login, file serving.

## Next phases (recommended order)
1. **Students module** → `StudentController`, `StudentRepository`, `views/students/*`, using `Validator`.
   (Smallest of the three people modules; becomes the template for the rest.)
2. **Teachers + Staff** → merge duplicate columns (see DATABASE.md) while rewriting.
3. **Information + Transparency** → one `BoardController` over a unified `board_posts` table.
4. **Account / School years / Calendar / Theme editor / Reports.**
5. Move the remaining page-specific stylesheets onto the `.ui-*` components (docs/UI.md), drop the
   `!important` button mapping in `theme.css`, and tighten the CSP (no inline scripts).
6. Automated tests (PHPUnit) for `Auth`, `Validator`, `Uploader`, repositories.

Each page script in `app/Modules` has a header comment naming its route and roles, so it is easy to
replace one file at a time: delete the script, add a controller, change one line in `routes/web.php`.
