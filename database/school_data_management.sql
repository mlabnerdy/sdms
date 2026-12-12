-- School Data Management System - full database (structure + current data)
-- = your original export + migrations 001, 002 and 003.
-- Fresh install: create the database 'school_data_management' in phpMyAdmin and import this file.
-- Existing database: do NOT import this; run database/migrations/001_*.sql, 002_*.sql, 003_*.sql instead.

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `bulletin_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bulletin_announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'General',
  `status` enum('Draft','Published') NOT NULL DEFAULT 'Draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `publish_date` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `calendar_event_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bulletin_calendar_event` (`calendar_event_id`),
  KEY `idx_bulletin_status_date` (`status`,`publish_date`),
  KEY `idx_bulletin_featured` (`is_featured`),
  KEY `fk_bulletin_created_by` (`created_by`),
  CONSTRAINT `fk_bulletin_calendar_event` FOREIGN KEY (`calendar_event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bulletin_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `bulletin_announcements` WRITE;
/*!40000 ALTER TABLE `bulletin_announcements` DISABLE KEYS */;
INSERT INTO `bulletin_announcements` VALUES
(1,'Tessting','Tester','uploads/bulletins/36045f8c19b59b4491c878c4fba5bc14.jpg','This is a graduated image','Academics','Published',1,'2026-10-18 10:37:00',3,NULL,'2026-10-18 08:37:41','2026-10-18 08:59:34');
/*!40000 ALTER TABLE `bulletin_announcements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `category` enum('Notice','Event','Academics','Community') NOT NULL DEFAULT 'Event',
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_calendar_event_date` (`event_date`),
  KEY `fk_calendar_created_by` (`created_by`),
  CONSTRAINT `fk_calendar_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE NO ACTION ON UPDATE CASCADE,
  CONSTRAINT `chk_calendar_times` CHECK (`end_time` is null or `start_time` is null or `end_time` >= `start_time`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `calendar_events` WRITE;
/*!40000 ALTER TABLE `calendar_events` DISABLE KEYS */;
INSERT INTO `calendar_events` VALUES
(1,'Testing','General Cleaning for Instrams event.','2026-10-19','08:00:00','17:00:00','SE Integrated School','Academics',3,'2026-10-18 09:06:42');
/*!40000 ALTER TABLE `calendar_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `documents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_type` enum('student','teacher','staff') NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_owner` (`owner_type`,`owner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_documents_owner_check` BEFORE INSERT ON `documents`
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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `information` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `school_year` varchar(9) DEFAULT NULL,
  `date_posted` date DEFAULT NULL,
  `status` enum('Published','Draft','Archived') NOT NULL DEFAULT 'Published',
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_information_created_by` (`created_by`),
  KEY `fk_information_updated_by` (`updated_by`),
  KEY `fk_information_school_year` (`school_year`),
  KEY `idx_information_status_date` (`status`,`date_posted`),
  KEY `idx_information_category` (`category`),
  CONSTRAINT `fk_information_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_information_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE NO ACTION ON UPDATE CASCADE,
  CONSTRAINT `fk_information_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `information` WRITE;
/*!40000 ALTER TABLE `information` DISABLE KEYS */;
INSERT INTO `information` VALUES
(1,'Test','Inventory','Test Test','2027-2028','2026-08-26','Draft','Personal Data Sheet (PDS) 2025 - CS Form 212 Revised 2025.pdf','uploads/information/info_6a8e96978da089.49788080_Personal_Data_Sheet__PDS__2025_-_CS_Form_212_Revised_2025.pdf','application/pdf',3,3,'2026-08-26 07:32:39','2026-09-08 04:50:37');
/*!40000 ALTER TABLE `information` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(80) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_lookup` (`username`,`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `school_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_years` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `school_year` varchar(9) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_school_year` (`school_year`),
  KEY `idx_school_year_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `school_years` WRITE;
/*!40000 ALTER TABLE `school_years` DISABLE KEYS */;
INSERT INTO `school_years` VALUES
(1,'2024-2025',1,'2026-08-26 06:06:10'),
(2,'2025-2026',1,'2026-08-26 06:06:10'),
(3,'2026-2027',1,'2026-08-26 06:06:10'),
(4,'2027-2028',1,'2026-08-26 06:14:19');
/*!40000 ALTER TABLE `school_years` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `full_name` varchar(305) GENERATED ALWAYS AS (trim(concat_ws(' ',`first_name`,nullif(`middle_name`,''),nullif(`last_name`,'')))) STORED,
  `photo` varchar(255) DEFAULT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `position_department` varchar(150) DEFAULT NULL,
  `other_info` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `plantilla_no` varchar(50) DEFAULT NULL,
  `first_day_of_service` date DEFAULT NULL,
  `current_latest_appointment` date DEFAULT NULL,
  `deped_email` varchar(150) DEFAULT NULL,
  `personal_email` varchar(150) DEFAULT NULL,
  `degree_finished` varchar(255) DEFAULT NULL,
  `specialization_prc_eligibility` varchar(255) DEFAULT NULL,
  `tin_no` varchar(30) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `prc_eligibility` varchar(255) DEFAULT NULL,
  `gsis_no` varchar(50) DEFAULT NULL,
  `philhealth_no` varchar(50) DEFAULT NULL,
  `salary_grade` tinyint(3) unsigned DEFAULT NULL,
  `step` tinyint(3) unsigned DEFAULT NULL,
  `training_accomplishments` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_id` (`employee_id`),
  KEY `idx_staff_user_id` (`user_id`),
  KEY `fk_staff_created_by` (`created_by`),
  KEY `fk_staff_updated_by` (`updated_by`),
  KEY `idx_staff_full_name` (`full_name`),
  CONSTRAINT `fk_staff_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_staff_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_staff_salary_grade` CHECK (`salary_grade` is null or `salary_grade` between 1 and 33),
  CONSTRAINT `chk_staff_step` CHECK (`step` is null or `step` between 1 and 8),
  CONSTRAINT `chk_staff_first_name` CHECK (char_length(trim(`first_name`)) > 0)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES
(1,3,NULL,3,'55-412341','Pony Plum','uploads/staff/f5cecdb776a993b3d6a68bce.webp','Pony',NULL,'Plum','1989-05-10','Male','P5 Brgy. Dulo Test 2 test test testteststtest','09091005012','','Registrar','','2026-08-08 06:40:37','2026-12-03 01:05:41','',NULL,NULL,'','','','','',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_staff_documents_cleanup` AFTER DELETE ON `staff`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'staff' AND `owner_id` = OLD.`id` */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `students` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lrn` varchar(12) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `parent_guardian` varchar(150) DEFAULT NULL,
  `grade_section` varchar(100) DEFAULT NULL,
  `other_info` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `school_id` varchar(6) NOT NULL DEFAULT '500634',
  `full_name` varchar(305) GENERATED ALWAYS AS (trim(concat_ws(' ',`first_name`,nullif(`middle_name`,''),nullif(`last_name`,'')))) STORED,
  `school_year` varchar(9) DEFAULT NULL,
  `emergency_name` varchar(100) DEFAULT NULL,
  `emergency_address` text DEFAULT NULL,
  `emergency_contact` varchar(11) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_lrn` (`lrn`),
  KEY `idx_students_school_year` (`school_year`),
  KEY `fk_students_created_by` (`created_by`),
  KEY `fk_students_updated_by` (`updated_by`),
  KEY `idx_students_grade_section` (`grade_section`),
  KEY `idx_students_full_name` (`full_name`),
  CONSTRAINT `fk_students_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_students_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE NO ACTION ON UPDATE CASCADE,
  CONSTRAINT `fk_students_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_students_lrn` CHECK (`lrn` is null or `lrn` regexp '^[0-9]{12}$'),
  CONSTRAINT `chk_students_first_name` CHECK (char_length(trim(`first_name`)) > 0)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES
(2,'500223090129','uploads/student/9c8376caecfe8279f2b1de75.jpg','Juan',NULL,'Dela Cruz','2018-08-14','Male','P-5 Brgy. V Doon St. Bacoor City','09325010012','Maria Dela Cruz','Grade I - Wonderful','','2026-08-14 06:36:57','2026-12-03 01:05:41','500634','Juan Dela Cruz','2027-2028','Maria Dela Cruz','P-5 Brgy. V Doon St. Bacoor City','09500093912',NULL,3);
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_students_documents_cleanup` AFTER DELETE ON `students`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'student' AND `owner_id` = OLD.`id` */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `system_theme_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_theme_settings` (
  `id` tinyint(3) unsigned NOT NULL,
  `button_color` char(7) NOT NULL DEFAULT '#0d6efd',
  `background_color` char(7) NOT NULL DEFAULT '#f5f8fc',
  `updated_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_theme_updated_by` (`updated_by`),
  CONSTRAINT `fk_theme_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `system_theme_settings` WRITE;
/*!40000 ALTER TABLE `system_theme_settings` DISABLE KEYS */;
INSERT INTO `system_theme_settings` VALUES
(1,'#087e8b','#edfafa',3,'2026-10-18 10:38:32');
/*!40000 ALTER TABLE `system_theme_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `teachers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teachers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `full_name` varchar(305) GENERATED ALWAYS AS (trim(concat_ws(' ',`first_name`,nullif(`middle_name`,''),nullif(`last_name`,'')))) STORED,
  `photo` varchar(255) DEFAULT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `position_department` varchar(150) DEFAULT NULL,
  `other_info` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `plantilla_no` varchar(50) DEFAULT NULL,
  `first_day_of_service` date DEFAULT NULL,
  `current_latest_appointment` date DEFAULT NULL,
  `deped_email` varchar(150) DEFAULT NULL,
  `personal_email` varchar(150) DEFAULT NULL,
  `degree_finished` varchar(255) DEFAULT NULL,
  `specialization_prc_eligibility` varchar(255) DEFAULT NULL,
  `tin_no` varchar(30) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `prc_eligibility` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `gsis_no` varchar(50) DEFAULT NULL,
  `philhealth_no` varchar(50) DEFAULT NULL,
  `salary_grade` tinyint(3) unsigned DEFAULT NULL,
  `step` tinyint(3) unsigned DEFAULT NULL,
  `training_accomplishments` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_id` (`employee_id`),
  KEY `fk_teachers_user` (`user_id`),
  KEY `fk_teachers_created_by` (`created_by`),
  KEY `fk_teachers_updated_by` (`updated_by`),
  KEY `idx_teachers_full_name` (`full_name`),
  CONSTRAINT `fk_teachers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_teachers_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_teachers_salary_grade` CHECK (`salary_grade` is null or `salary_grade` between 1 and 33),
  CONSTRAINT `chk_teachers_step` CHECK (`step` is null or `step` between 1 and 8),
  CONSTRAINT `chk_teachers_first_name` CHECK (char_length(trim(`first_name`)) > 0)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `teachers` WRITE;
/*!40000 ALTER TABLE `teachers` DISABLE KEYS */;
INSERT INTO `teachers` VALUES
(4,5,'55-412322','Maria Dela Cruz',NULL,'Maria',NULL,'Dela Cruz',NULL,'','Test test test','09325010012',NULL,'','','2026-08-14 08:35:21','2026-12-03 01:05:41','3212331','2026-08-09','2026-08-04','sample@deped.gov.ph','sampleemail@email.com','Bachelor of Secondary Education','2132158921839','2348237482374','2026-08-09',NULL,NULL,NULL,3,NULL,NULL,NULL,NULL,NULL),
(6,NULL,'5623626','Jane Doe',NULL,'Jane',NULL,'Doe','2026-08-03','Female','Purok test','09667183489',NULL,'Teacher II','','2026-08-18 07:14:54','2026-12-03 01:05:41','84566356','2026-08-03','2026-08-11','sample2@deped.gov.ph','sample2email@email.com','Bachelor of Secondary Education','Mathematics','63466345',NULL,NULL,NULL,NULL,3,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `teachers` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_teachers_documents_cleanup` AFTER DELETE ON `teachers`
FOR EACH ROW DELETE FROM `documents` WHERE `owner_type` = 'teacher' AND `owner_id` = OLD.`id` */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `transparency`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `transparency` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `school_year` varchar(9) DEFAULT NULL,
  `date_posted` date DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `status` enum('Published','Draft','Archived') NOT NULL DEFAULT 'Published',
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_transparency_category` (`category`),
  KEY `idx_transparency_school_year` (`school_year`),
  KEY `idx_transparency_status` (`status`),
  KEY `idx_transparency_created_by` (`created_by`),
  KEY `idx_transparency_updated_by` (`updated_by`),
  KEY `idx_transparency_status_date` (`status`,`date_posted`),
  CONSTRAINT `fk_transparency_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_transparency_school_year` FOREIGN KEY (`school_year`) REFERENCES `school_years` (`school_year`) ON DELETE NO ACTION ON UPDATE CASCADE,
  CONSTRAINT `fk_transparency_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transparency` WRITE;
/*!40000 ALTER TABLE `transparency` DISABLE KEYS */;
INSERT INTO `transparency` VALUES
(2,'Test',NULL,'Test',NULL,NULL,'PARQPlus2025ImageFile.pdf','uploads/transparency/dd5b6adf05f2e730830ce248.pdf','application/pdf','Archived',3,3,'2026-08-26 07:57:14','2026-09-08 04:50:47');
/*!40000 ALTER TABLE `transparency` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(305) GENERATED ALWAYS AS (trim(concat_ws(' ',`first_name`,nullif(`middle_name`,''),nullif(`last_name`,'')))) STORED,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `username` varchar(80) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Administrator','Teacher','Staff') NOT NULL DEFAULT 'Staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_full_name` (`full_name`),
  CONSTRAINT `chk_users_first_name` CHECK (char_length(trim(`first_name`)) > 0)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(3,'Pony Plum','Pony',NULL,'Plum','admin','$2y$10$Ac8nA3ihwRwYAD79aVa0Cek8PoEntBVi52MfUFgGM2Glpj692PJcC','Administrator','2026-08-08 06:15:44'),
(4,'Administrator','Administrator',NULL,'','admin1','$2y$10$G6yetdIXtHMhGqMg6wIP/.ye39JDvM2BD9bp1PVjoRxEMVibXoPJG','Administrator','2026-08-11 09:14:04'),
(5,'Maria Dela Cruz','Maria',NULL,'Dela Cruz','teacher','$2y$10$wG7z.C4jaU3sl7L1DyGQo.cSfGUw5.ipzN8zMiLSQ5e1rKMXniOl.','Teacher','2026-08-14 06:46:24');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

