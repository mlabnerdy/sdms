-- =============================================================================
-- OPTIONAL but recommended for any real deployment: a limited MySQL account.
--
-- The application currently connects as 'root' with an empty password (the
-- XAMPP default, kept unchanged on purpose). That is fine on a personal
-- computer, but on a real server anyone who finds a bug would own the whole
-- MySQL server. This account can only read/write the school database and
-- cannot drop tables, create users or read other databases.
--
-- 1) Change 'ChangeThisPassword!' and run this file in phpMyAdmin (SQL tab).
-- 2) Put the same user/password in config/database.php.
-- 3) Remove or password-protect the 'root' account for network access.
-- =============================================================================

CREATE USER IF NOT EXISTS 'sdms_app'@'localhost' IDENTIFIED BY 'ChangeThisPassword!';

GRANT SELECT, INSERT, UPDATE, DELETE
   ON `school_data_management`.* TO 'sdms_app'@'localhost';

-- The backup screen reads table structure and triggers:
GRANT SHOW VIEW, TRIGGER ON `school_data_management`.* TO 'sdms_app'@'localhost';

FLUSH PRIVILEGES;
