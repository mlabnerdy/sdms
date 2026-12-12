# Database notes

Credentials and database name are unchanged (`config/database.php`).
Migration `database/migrations/001_integrity_and_security.sql` is additive: it renames and drops nothing.
Migration `002_theme_two_colors.sql` removes the seven unused colour columns from `system_theme_settings`
(only `background_color` and `button_color` remain).
Migration `003_split_names_and_calendar_bulletin.sql`:
- **Names:** `students`, `teachers`, `staff` and `users` now store `first_name`, `middle_name` (optional) and `last_name`.
  `full_name` is a *generated* column ("First Middle Last"), so lists, search and exports keep working and the combined name can never
  be out of date. Existing names are split automatically (surname particles such as *Dela*, *De la*, *San* stay with the last name);
  single-word names get an empty last name and should be completed by hand.
- **Calendar → Bulletin:** `bulletin_announcements.calendar_event_id` (UNIQUE, foreign key `ON DELETE CASCADE`) links a post to its
  calendar event. Upcoming events that already exist are posted when the migration runs.

## Applied in migration 001

- **Referential integrity:** 18 foreign keys — every `created_by` / `updated_by` → `users.id`;
  `students/information/transparency.school_year` → `school_years.school_year`.
- **Consistent types:** all user-id columns `INT UNSIGNED`; `information.status` is now an ENUM like
  `transparency.status`; `school_year` columns are `VARCHAR(9)` everywhere.
- **Engine/charset:** `teachers` and `staff` converted to InnoDB / utf8mb4.
- **Indexes:** name search on students/teachers/staff, `users.role`, board status+date, UNIQUE `students.lrn`.
- **Checks:** LRN = 12 digits, salary grade 1–33, step 1–8, calendar end ≥ start.
- **`documents` (polymorphic owner):** a plain FK cannot point at three tables, so triggers refuse
  an unknown owner and remove document rows when a student/teacher/staff row is deleted.
- **`login_attempts`:** brute-force throttle table.

## Normalization status (what is NOT done yet, and why)

These need the page scripts to change at the same time, so they are scheduled in `ROADMAP.md`:

| Issue | Normal form | Planned fix |
|---|---|---|
| `teachers`/`staff` carry duplicate columns: `date_of_birth` + `birthdate`, `email` + `deped_email`/`personal_email`, `specialization_prc_eligibility` + `specialization` + `prc_eligibility` | redundancy / 3NF | keep one column of each pair, migrate data |
| `teachers` and `staff` are the same entity with 30 identical columns | 3NF | one `employees` table + `employee_type`, or a shared `people` supertype |
| `students.grade_section` = "Grade I - Wonderful" | 1NF (non-atomic) | `grade_levels` + `sections` tables |
| `students.school_id` (constant per school) | 3NF (depends on school, not student) | `school_settings` table |
| `students.parent_guardian` + `emergency_*` stored on the student | 3NF | `guardians` table |
| `information` and `transparency` are structurally identical | duplication | single `board_posts` table with `board` column |
