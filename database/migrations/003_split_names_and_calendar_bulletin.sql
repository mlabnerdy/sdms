-- =============================================================================
-- Migration 003 - First / Middle / Last name  +  Calendar events on the Bulletin Board
-- Run ONCE, after 001 and 002.  Back up first.
--
-- PART A  students, teachers, staff and users get first_name, middle_name (optional)
--         and last_name.  The old full_name column is REPLACED by a generated column
--         with the same name ("First Middle Last"), so every list, search, export and
--         report that reads full_name keeps working and can never go out of date.
--         Existing names are split automatically:
--             "Juan Dela Cruz"     -> Juan | (none)  | Dela Cruz   (surname particles stay with the surname)
--             "Maria Santos Reyes" -> Maria | Santos | Reyes
--             "Pony Plum"          -> Pony  | (none)  | Plum
--         Names with a single word get an empty last name - open the record and complete it.
--         Teacher / staff names that differ from their login account are made equal (profile wins).
--
-- PART B  bulletin_announcements.calendar_event_id links a Bulletin post to the
--         Calendar event it came from (deleting the event deletes the post).
--         Existing upcoming events are posted to the Bulletin Board now.
-- =============================================================================

-- ---------------------------------------------------------------- PART A ----

-- A1. New columns (full_name is still there while we split it)
ALTER TABLE `students`
  ADD COLUMN `first_name`  VARCHAR(100) NOT NULL DEFAULT '' AFTER `full_name`,
  ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`,
  ADD COLUMN `last_name`   VARCHAR(100) NOT NULL DEFAULT '' AFTER `middle_name`;
ALTER TABLE `teachers`
  ADD COLUMN `first_name`  VARCHAR(100) NOT NULL DEFAULT '' AFTER `full_name`,
  ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`,
  ADD COLUMN `last_name`   VARCHAR(100) NOT NULL DEFAULT '' AFTER `middle_name`;
ALTER TABLE `staff`
  ADD COLUMN `first_name`  VARCHAR(100) NOT NULL DEFAULT '' AFTER `full_name`,
  ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`,
  ADD COLUMN `last_name`   VARCHAR(100) NOT NULL DEFAULT '' AFTER `middle_name`;
ALTER TABLE `users`
  ADD COLUMN `first_name`  VARCHAR(100) NOT NULL DEFAULT '' AFTER `full_name`,
  ADD COLUMN `middle_name` VARCHAR(100) NULL AFTER `first_name`,
  ADD COLUMN `last_name`   VARCHAR(100) NOT NULL DEFAULT '' AFTER `middle_name`;

-- A2. Split.  Step 1: first name + last name.
--     last name = the last word, plus a leading particle (de, dela, del, delos, de la,
--     de los, san, santa, van, von, mc, mac) when there is one.
UPDATE `students` SET
  `first_name` = SUBSTRING_INDEX(TRIM(`full_name`), ' ', 1),
  `last_name`  = CASE WHEN LOCATE(' ', TRIM(`full_name`)) = 0 THEN ''
                      ELSE TRIM(REGEXP_SUBSTR(TRIM(`full_name`), '((dela|de la|de los|delos|del|de|san|santa|van|von|mc|mac) +)?[^ ]+$')) END;
UPDATE `teachers` SET
  `first_name` = SUBSTRING_INDEX(TRIM(`full_name`), ' ', 1),
  `last_name`  = CASE WHEN LOCATE(' ', TRIM(`full_name`)) = 0 THEN ''
                      ELSE TRIM(REGEXP_SUBSTR(TRIM(`full_name`), '((dela|de la|de los|delos|del|de|san|santa|van|von|mc|mac) +)?[^ ]+$')) END;
UPDATE `staff` SET
  `first_name` = SUBSTRING_INDEX(TRIM(`full_name`), ' ', 1),
  `last_name`  = CASE WHEN LOCATE(' ', TRIM(`full_name`)) = 0 THEN ''
                      ELSE TRIM(REGEXP_SUBSTR(TRIM(`full_name`), '((dela|de la|de los|delos|del|de|san|santa|van|von|mc|mac) +)?[^ ]+$')) END;
UPDATE `users` SET
  `first_name` = SUBSTRING_INDEX(TRIM(`full_name`), ' ', 1),
  `last_name`  = CASE WHEN LOCATE(' ', TRIM(`full_name`)) = 0 THEN ''
                      ELSE TRIM(REGEXP_SUBSTR(TRIM(`full_name`), '((dela|de la|de los|delos|del|de|san|santa|van|von|mc|mac) +)?[^ ]+$')) END;

--     Step 2: whatever is left between first and last name is the middle name.
UPDATE `students` SET `middle_name` = NULLIF(TRIM(SUBSTRING(TRIM(`full_name`), CHAR_LENGTH(`first_name`) + 1,
       CHAR_LENGTH(TRIM(`full_name`)) - CHAR_LENGTH(`first_name`) - CHAR_LENGTH(`last_name`))), '');
UPDATE `teachers` SET `middle_name` = NULLIF(TRIM(SUBSTRING(TRIM(`full_name`), CHAR_LENGTH(`first_name`) + 1,
       CHAR_LENGTH(TRIM(`full_name`)) - CHAR_LENGTH(`first_name`) - CHAR_LENGTH(`last_name`))), '');
UPDATE `staff` SET `middle_name` = NULLIF(TRIM(SUBSTRING(TRIM(`full_name`), CHAR_LENGTH(`first_name`) + 1,
       CHAR_LENGTH(TRIM(`full_name`)) - CHAR_LENGTH(`first_name`) - CHAR_LENGTH(`last_name`))), '');
UPDATE `users` SET `middle_name` = NULLIF(TRIM(SUBSTRING(TRIM(`full_name`), CHAR_LENGTH(`first_name`) + 1,
       CHAR_LENGTH(TRIM(`full_name`)) - CHAR_LENGTH(`first_name`) - CHAR_LENGTH(`last_name`))), '');

-- A3. Replace full_name by a generated column ("First Middle Last")
ALTER TABLE `students` DROP COLUMN `full_name`;
ALTER TABLE `teachers` DROP COLUMN `full_name`;
ALTER TABLE `staff`    DROP COLUMN `full_name`;
ALTER TABLE `users`    DROP COLUMN `full_name`;

ALTER TABLE `students` ADD COLUMN `full_name` VARCHAR(305)
  GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`, ''), NULLIF(`last_name`, '')))) STORED AFTER `school_id`;
ALTER TABLE `teachers` ADD COLUMN `full_name` VARCHAR(305)
  GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`, ''), NULLIF(`last_name`, '')))) STORED AFTER `employee_id`;
ALTER TABLE `staff`    ADD COLUMN `full_name` VARCHAR(305)
  GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`, ''), NULLIF(`last_name`, '')))) STORED AFTER `employee_id`;
ALTER TABLE `users`    ADD COLUMN `full_name` VARCHAR(305)
  GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', `first_name`, NULLIF(`middle_name`, ''), NULLIF(`last_name`, '')))) STORED AFTER `id`;

-- A4. Search indexes (dropped together with the old column) + a first name is always required
ALTER TABLE `students` ADD KEY `idx_students_full_name` (`full_name`),
  ADD CONSTRAINT `chk_students_first_name` CHECK (CHAR_LENGTH(TRIM(`first_name`)) > 0);
ALTER TABLE `teachers` ADD KEY `idx_teachers_full_name` (`full_name`),
  ADD CONSTRAINT `chk_teachers_first_name` CHECK (CHAR_LENGTH(TRIM(`first_name`)) > 0);
ALTER TABLE `staff`    ADD KEY `idx_staff_full_name` (`full_name`),
  ADD CONSTRAINT `chk_staff_first_name` CHECK (CHAR_LENGTH(TRIM(`first_name`)) > 0);
ALTER TABLE `users`    ADD KEY `idx_users_full_name` (`full_name`),
  ADD CONSTRAINT `chk_users_first_name` CHECK (CHAR_LENGTH(TRIM(`first_name`)) > 0);

-- A5. One-time clean-up of names that had already drifted apart: the teacher / staff profile
--     (the record administrators edit) wins over the login account it is linked to.
UPDATE `users` u JOIN `teachers` t ON t.`user_id` = u.`id`
   SET u.`first_name` = t.`first_name`, u.`middle_name` = t.`middle_name`, u.`last_name` = t.`last_name`;
UPDATE `users` u JOIN `staff` s ON s.`user_id` = u.`id`
   SET u.`first_name` = s.`first_name`, u.`middle_name` = s.`middle_name`, u.`last_name` = s.`last_name`;

-- ---------------------------------------------------------------- PART B ----

ALTER TABLE `bulletin_announcements`
  ADD COLUMN `calendar_event_id` INT UNSIGNED NULL AFTER `created_by`,
  ADD UNIQUE KEY `uq_bulletin_calendar_event` (`calendar_event_id`),
  ADD CONSTRAINT `fk_bulletin_calendar_event` FOREIGN KEY (`calendar_event_id`)
      REFERENCES `calendar_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- Post the events that are still to come (title, details and category are copied;
-- date, time and place are read from the event itself when the post is shown).
INSERT INTO `bulletin_announcements`
  (`title`, `description`, `image_path`, `image_alt`, `category`, `status`, `is_featured`, `publish_date`, `created_by`, `calendar_event_id`)
SELECT e.`title`, COALESCE(e.`description`, ''), '', NULL, e.`category`, 'Published', 0, e.`created_at`, e.`created_by`, e.`id`
  FROM `calendar_events` e
 WHERE e.`event_date` >= CURDATE()
   AND NOT EXISTS (SELECT 1 FROM `bulletin_announcements` b WHERE b.`calendar_event_id` = e.`id`);
