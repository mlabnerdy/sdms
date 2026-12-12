-- =============================================================================
-- Migration 001 - integrity, indexes and login throttling
-- Database: school_data_management      Run ONCE on an existing database.
--
-- Backup first (Reports > Backup, or phpMyAdmin > Export).
-- Nothing here renames or drops a column, so every existing page keeps working.
--
-- What this does
--   1. login_attempts table (used by App\Core\Auth for brute-force protection)
--   2. Same storage engine / charset on every table (teachers + staff were missing it)
--   3. Foreign keys for every "created_by / updated_by / school_year" relationship
--   4. Missing indexes (search + foreign keys) and UNIQUE on students.lrn
--   5. CHECK constraints for values the forms already restrict
--   6. documents: triggers that enforce the owner relationship (polymorphic FK)
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Login throttling ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(80)  NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL,
  `attempted_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_lookup` (`username`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Consistent engine + charset ---------------------------------------------
ALTER TABLE `teachers` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `staff`    ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 3a. Same data type for every "user id" column, so they can reference users.id
ALTER TABLE `students`
  MODIFY `created_by` INT UNSIGNED NULL,
  MODIFY `updated_by` INT UNSIGNED NULL;
ALTER TABLE `teachers`
  MODIFY `created_by` INT UNSIGNED NULL,
  MODIFY `updated_by` INT UNSIGNED NULL;
ALTER TABLE `information`
  MODIFY `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  MODIFY `created_by` INT UNSIGNED NULL,
  MODIFY `updated_by` INT UNSIGNED NULL,
  MODIFY `school_year` VARCHAR(9) NULL,
  MODIFY `status` ENUM('Published','Draft','Archived') NOT NULL DEFAULT 'Published';
ALTER TABLE `transparency`
  MODIFY `school_year` VARCHAR(9) NULL;
ALTER TABLE `calendar_events`
  MODIFY `created_by` INT UNSIGNED NOT NULL;
ALTER TABLE `system_theme_settings`
  MODIFY `updated_by` INT UNSIGNED NULL;

-- 3b. Foreign keys -------------------------------------------------------------
-- Deleting a user keeps the record but forgets who created it (SET NULL);
-- records that REQUIRE an author (bulletin, calendar) block the deletion (RESTRICT).
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_created_by`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_students_updated_by`  FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_students_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `teachers`
  ADD CONSTRAINT `fk_teachers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_teachers_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `staff`
  ADD CONSTRAINT `fk_staff_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_staff_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `information`
  ADD CONSTRAINT `fk_information_created_by`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_information_updated_by`  FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_information_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `transparency`
  ADD CONSTRAINT `fk_transparency_created_by`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transparency_updated_by`  FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transparency_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `bulletin_announcements`
  ADD CONSTRAINT `fk_bulletin_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `calendar_events`
  ADD CONSTRAINT `fk_calendar_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `system_theme_settings`
  ADD CONSTRAINT `fk_theme_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 4. Indexes ---------------------------------------------------------------------
-- An empty LRN must be NULL (not '') so the UNIQUE key and CHECK below accept it.
UPDATE `students` SET `lrn` = NULL WHERE `lrn` = '';

ALTER TABLE `students`
  ADD UNIQUE KEY `uq_students_lrn` (`lrn`),             -- NULL allowed, duplicates not
  ADD KEY `idx_students_full_name` (`full_name`),
  ADD KEY `idx_students_grade_section` (`grade_section`);
ALTER TABLE `teachers` ADD KEY `idx_teachers_full_name` (`full_name`);
ALTER TABLE `staff`    ADD KEY `idx_staff_full_name` (`full_name`);
ALTER TABLE `users`    ADD KEY `idx_users_role` (`role`);
ALTER TABLE `information`
  ADD KEY `idx_information_status_date` (`status`, `date_posted`),
  ADD KEY `idx_information_category` (`category`);
ALTER TABLE `transparency` ADD KEY `idx_transparency_status_date` (`status`, `date_posted`);

-- 5. CHECK constraints (the forms already enforce these; now the database does too)
ALTER TABLE `teachers`
  ADD CONSTRAINT `chk_teachers_salary_grade` CHECK (`salary_grade` IS NULL OR `salary_grade` BETWEEN 1 AND 33),
  ADD CONSTRAINT `chk_teachers_step`         CHECK (`step` IS NULL OR `step` BETWEEN 1 AND 8);
ALTER TABLE `staff`
  ADD CONSTRAINT `chk_staff_salary_grade` CHECK (`salary_grade` IS NULL OR `salary_grade` BETWEEN 1 AND 33),
  ADD CONSTRAINT `chk_staff_step`         CHECK (`step` IS NULL OR `step` BETWEEN 1 AND 8);
ALTER TABLE `students`
  ADD CONSTRAINT `chk_students_lrn` CHECK (`lrn` IS NULL OR `lrn` REGEXP '^[0-9]{12}$');
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `chk_calendar_times` CHECK (`end_time` IS NULL OR `start_time` IS NULL OR `end_time` >= `start_time`);

SET FOREIGN_KEY_CHECKS = 1;

-- 6. documents: owner_type + owner_id points at one of three tables, which a plain
--    foreign key cannot express. These triggers give the same guarantee.
DROP TRIGGER IF EXISTS `trg_documents_owner_check`;
DROP TRIGGER IF EXISTS `trg_students_documents_cleanup`;
DROP TRIGGER IF EXISTS `trg_teachers_documents_cleanup`;
DROP TRIGGER IF EXISTS `trg_staff_documents_cleanup`;

DELIMITER $$

-- Refuse a document whose owner does not exist.
CREATE TRIGGER `trg_documents_owner_check` BEFORE INSERT ON `documents`
FOR EACH ROW
BEGIN
  DECLARE owner_exists INT DEFAULT 0;
  IF NEW.owner_type = 'student' THEN
    SELECT COUNT(*) INTO owner_exists FROM `students` WHERE `id` = NEW.owner_id;
  ELSEIF NEW.owner_type = 'teacher' THEN
    SELECT COUNT(*) INTO owner_exists FROM `teachers` WHERE `id` = NEW.owner_id;
  ELSE
    SELECT COUNT(*) INTO owner_exists FROM `staff` WHERE `id` = NEW.owner_id;
  END IF;
  IF owner_exists = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'documents.owner_id does not exist for this owner_type';
  END IF;
END$$

-- When a person is deleted, remove their document rows (no orphans).
CREATE TRIGGER `trg_students_documents_cleanup` AFTER DELETE ON `students`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'student' AND `owner_id` = OLD.`id`$$

CREATE TRIGGER `trg_teachers_documents_cleanup` AFTER DELETE ON `teachers`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'teacher' AND `owner_id` = OLD.`id`$$

CREATE TRIGGER `trg_staff_documents_cleanup` AFTER DELETE ON `staff`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'staff' AND `owner_id` = OLD.`id`$$

DELIMITER ;
