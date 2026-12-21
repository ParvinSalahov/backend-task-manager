-- Local development setup: this script drops and recreates the task_manager_project tables.
-- Back up any database you need before running it. Do not run it on a live database.
CREATE DATABASE IF NOT EXISTS `task_manager_project`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `task_manager_project`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `tasks_tags`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `tags`;
DROP TABLE IF EXISTS `statuses`;
DROP TABLE IF EXISTS `priorities`;
DROP TABLE IF EXISTS `estimated_times`;
DROP TABLE IF EXISTS `categories`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `categories` (
  `idCategory_` INT NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`idCategory_`),
  UNIQUE KEY `uq_categories_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`idCategory_`, `category`) VALUES
(1, 'personal'),
(2, 'work'),
(3, 'study'),
(4, 'shopping');

CREATE TABLE `estimated_times` (
  `idTime_` INT NOT NULL AUTO_INCREMENT,
  `estimatedMinutes` INT NOT NULL,
  PRIMARY KEY (`idTime_`),
  UNIQUE KEY `uq_estimated_times_minutes` (`estimatedMinutes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estimated_times` (`idTime_`, `estimatedMinutes`) VALUES
(1, 20),
(2, 40),
(3, 60),
(4, 90);

CREATE TABLE `priorities` (
  `idPriority_` INT NOT NULL AUTO_INCREMENT,
  `priority` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`idPriority_`),
  UNIQUE KEY `uq_priorities_priority` (`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `priorities` (`idPriority_`, `priority`) VALUES
(1, 'not important at all'),
(2, 'not important'),
(3, 'important'),
(4, 'very important'),
(5, 'very very important');

CREATE TABLE `statuses` (
  `idStatus_` INT NOT NULL AUTO_INCREMENT,
  `status` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`idStatus_`),
  UNIQUE KEY `uq_statuses_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `statuses` (`idStatus_`, `status`) VALUES
(1, 'Pending'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'Cancelled');

CREATE TABLE `tags` (
  `idTag_` INT NOT NULL AUTO_INCREMENT,
  `tagName` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`idTag_`),
  UNIQUE KEY `uq_tags_tag_name` (`tagName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tags` (`idTag_`, `tagName`) VALUES
(1, 'urgent'),
(2, 'home'),
(3, 'health'),
(4, 'finance'),
(5, 'school'),
(6, 'errands');

CREATE TABLE `tasks` (
  `idTask` INT NOT NULL AUTO_INCREMENT,
  `taskLable` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `creationDate` DATE NOT NULL,
  `dueDate` DATE DEFAULT NULL,
  `idPriority_` INT NOT NULL,
  `idStatus_` INT NOT NULL,
  `idCategory_` INT NOT NULL,
  `idTime_` INT NOT NULL,
  PRIMARY KEY (`idTask`),
  KEY `idx_tasks_priority` (`idPriority_`),
  KEY `idx_tasks_status` (`idStatus_`),
  KEY `idx_tasks_category` (`idCategory_`),
  KEY `idx_tasks_time` (`idTime_`),
  KEY `idx_tasks_due_date` (`dueDate`),
  CONSTRAINT `fk_tasks_priority` FOREIGN KEY (`idPriority_`) REFERENCES `priorities` (`idPriority_`),
  CONSTRAINT `fk_tasks_status` FOREIGN KEY (`idStatus_`) REFERENCES `statuses` (`idStatus_`),
  CONSTRAINT `fk_tasks_category` FOREIGN KEY (`idCategory_`) REFERENCES `categories` (`idCategory_`),
  CONSTRAINT `fk_tasks_time` FOREIGN KEY (`idTime_`) REFERENCES `estimated_times` (`idTime_`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tasks`
  (`idTask`, `taskLable`, `description`, `creationDate`, `dueDate`, `idPriority_`, `idStatus_`, `idCategory_`, `idTime_`)
VALUES
(1, 'Weekly Groceries', 'Buy groceries for the week', '2025-01-05', '2025-01-07', 3, 1, 4, 1),
(2, 'Project Report', 'Finish the project report for the manager', '2025-01-06', '2025-01-10', 5, 2, 2, 3),
(3, 'Math Chapter 5', 'Study chapter 5 of the math textbook', '2025-01-07', '2025-01-12', 3, 1, 3, 4),
(4, 'Dentist Visit', 'Schedule dentist appointment', '2025-01-08', '2025-01-15', 2, 1, 1, 1),
(5, 'Monday Slides', 'Prepare presentation slides for Monday meeting', '2025-01-09', '2025-01-13', 5, 2, 2, 4),
(6, 'Morning Run', 'Go for a 30-minute morning run', '2025-01-10', '2025-01-11', 2, 3, 1, 2),
(7, 'Utility Bills', 'Review and pay monthly utility bills', '2025-01-11', '2025-01-14', 4, 1, 1, 1),
(8, 'History Quiz', 'Complete online quiz for history class', '2025-01-12', '2025-01-13', 4, 2, 3, 2),
(9, 'Birthday Gift', 'Buy birthday gift for friend', '2025-01-13', '2025-01-16', 3, 2, 4, 2),
(10, 'Assigned Novel', 'Read 20 pages of the assigned novel', '2025-01-14', '2025-01-18', 2, 1, 3, 2),
(11, 'Login Bugfix', 'Fix the bug in the login feature', '2025-01-15', '2025-01-17', 5, 2, 2, 3),
(12, 'Home Office Cleanup', 'Clean and organize the home office', '2025-01-16', '2025-01-20', 1, 1, 1, 3);

CREATE TABLE `tasks_tags` (
  `idTask` INT NOT NULL,
  `idTag_` INT NOT NULL,
  PRIMARY KEY (`idTask`, `idTag_`),
  KEY `idx_tasks_tags_tag` (`idTag_`),
  CONSTRAINT `fk_tasks_tags_task` FOREIGN KEY (`idTask`) REFERENCES `tasks` (`idTask`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_tags_tag` FOREIGN KEY (`idTag_`) REFERENCES `tags` (`idTag_`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tasks_tags` (`idTask`, `idTag_`) VALUES
(1, 6),
(2, 1),
(2, 4),
(3, 5),
(4, 3),
(5, 1),
(6, 3),
(7, 4),
(8, 5),
(9, 4),
(9, 6),
(10, 5),
(11, 1),
(12, 2);
