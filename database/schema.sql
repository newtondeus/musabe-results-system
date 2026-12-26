-- ============================================================================
-- Musabe Girls Secondary School - Results System
-- MySQL Database Schema & Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `musabe_results`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `musabe_results`;

-- ----------------------------------------------------------------------------
-- Teachers (Walimu)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `teachers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NOT NULL,
  `subjects` VARCHAR(255) NOT NULL,
  `role` ENUM('Subject Teacher', 'Class Teacher', 'Academic Officer', 'Head of Department') NOT NULL DEFAULT 'Subject Teacher',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Classes / Streams (Madarasa & Mikondo)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `class_streams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `form_level` ENUM('Form 1', 'Form 2', 'Form 3', 'Form 4') NOT NULL,
  `stream_name` VARCHAR(10) NOT NULL,
  `class_teacher_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_form_stream` (`form_level`, `stream_name`),
  CONSTRAINT `fk_stream_teacher`
    FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Students (Wanafunzi)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admission_no` VARCHAR(40) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `form_level` ENUM('Form 1', 'Form 2', 'Form 3', 'Form 4') NOT NULL,
  `stream_name` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_student_class` (`form_level`, `stream_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Subjects
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL UNIQUE,
  `code` VARCHAR(16) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Examinations (Mitihani)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `exam_type` ENUM('Monthly', 'Mid-Term', 'Terminal', 'Annual', 'Mock') NOT NULL DEFAULT 'Mid-Term',
  `term` ENUM('Term 1', 'Term 2') NOT NULL DEFAULT 'Term 1',
  `academic_year` YEAR NOT NULL DEFAULT 2026,
  `status` ENUM('Active', 'Completed', 'Upcoming') NOT NULL DEFAULT 'Upcoming',
  `exam_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Marks / Results
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `marks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `score` TINYINT UNSIGNED NOT NULL,
  `entered_by` VARCHAR(120) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_exam_student_subject` (`exam_id`, `student_id`, `subject_id`),
  CONSTRAINT `fk_mark_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mark_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mark_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

INSERT IGNORE INTO `teachers` (`id`, `full_name`, `email`, `phone`, `subjects`, `role`) VALUES
(1, 'Mwl. Baraka Joseph',   'b.joseph@musabe.ac.tz',   '0754 112 233', 'Mathematics, Physics',    'Class Teacher'),
(2, 'Mwl. Neema Mwamba',    'n.mwamba@musabe.ac.tz',   '0755 223 344', 'English, Literature',     'Class Teacher'),
(3, 'Mwl. Juma Hassan',     'j.hassan@musabe.ac.tz',   '0767 334 455', 'Chemistry, Biology',      'Head of Department'),
(4, 'Mwl. Grace Kimaro',    'g.kimaro@musabe.ac.tz',   '0713 445 566', 'Kiswahili, History',      'Class Teacher'),
(5, 'Mwl. Peter Mwalimu',   'p.mwalimu@musabe.ac.tz',  '0784 556 677', 'Geography, Civics',       'Class Teacher'),
(6, 'Mwl. Rehema Bakari',   'r.bakari@musabe.ac.tz',   '0752 667 788', 'Book-keeping, Commerce',  'Subject Teacher'),
(7, 'Mwl. Emanuel Charles', 'e.charles@musabe.ac.tz',  '0762 778 899', 'ICT, Mathematics',        'Academic Officer'),
(8, 'Mwl. Sophia Mrosso',   's.mrosso@musabe.ac.tz',   '0714 889 900', 'Biology, Chemistry',      'Class Teacher');

INSERT IGNORE INTO `class_streams` (`form_level`, `stream_name`, `class_teacher_id`) VALUES
('Form 1', 'A', 1),
('Form 1', 'B', 2),
('Form 2', 'A', 4),
('Form 2', 'B', 5),
('Form 3', 'A', 8),
('Form 3', 'B', NULL),
('Form 4', 'A', 3),
('Form 4', 'B', 6);

INSERT IGNORE INTO `students` (`id`, `admission_no`, `full_name`, `form_level`, `stream_name`) VALUES
(1,  'MGS-2026-001', 'Amina Juma',       'Form 1', 'A'),
(2,  'MGS-2026-002', 'Neema Mwamba',     'Form 1', 'A'),
(3,  'MGS-2026-003', 'Zawadi Petro',     'Form 1', 'A'),
(4,  'MGS-2026-004', 'Halima Bakari',    'Form 1', 'A'),
(5,  'MGS-2026-005', 'Faraja Eliud',     'Form 1', 'A'),
(6,  'MGS-2026-006', 'Esther Emmanuel',  'Form 1', 'B'),
(7,  'MGS-2026-007', 'Salma Rashid',     'Form 1', 'B'),
(8,  'MGS-2026-008', 'Mariam Shaban',    'Form 2', 'A'),
(9,  'MGS-2026-009', 'Beatrice Paul',    'Form 2', 'A'),
(10, 'MGS-2026-010', 'Tatu Ismail',      'Form 3', 'A'),
(11, 'MGS-2026-011', 'Diana Gabriel',    'Form 4', 'A'),
(12, 'MGS-2026-012', 'Happyness Simon',  'Form 4', 'B');

INSERT IGNORE INTO `subjects` (`id`, `name`, `code`) VALUES
(1, 'Mathematics', 'MATH'),
(2, 'English',     'ENGL'),
(3, 'Kiswahili',   'KISW'),
(4, 'Physics',     'PHYS'),
(5, 'Chemistry',   'CHEM'),
(6, 'Biology',     'BIOL'),
(7, 'Geography',   'GEOG'),
(8, 'History',     'HIST'),
(9, 'Civics',      'CIVI');

INSERT IGNORE INTO `exams` (`id`, `name`, `exam_type`, `term`, `academic_year`, `status`, `exam_date`) VALUES
(1, 'Monthly Test - Feb',   'Monthly',  'Term 1', 2026, 'Completed', '2026-02-20'),
(2, 'Term 1 Mid-Term',      'Mid-Term', 'Term 1', 2026, 'Active',    '2026-03-25'),
(3, 'Term 1 Terminal',      'Terminal', 'Term 1', 2026, 'Upcoming',  '2026-05-28'),
(4, 'Monthly Test - Aug',   'Monthly',  'Term 2', 2026, 'Upcoming',  '2026-08-21'),
(5, 'Annual Examinations',  'Annual',   'Term 2', 2026, 'Upcoming',  '2026-11-20');

-- Sample Marks for Term 1 Mid-Term (Form 1A)
INSERT IGNORE INTO `marks` (`exam_id`, `student_id`, `subject_id`, `score`, `entered_by`) VALUES
(2, 1, 1, 84, 'Mwl. Baraka Joseph'),
(2, 2, 1, 72, 'Mwl. Baraka Joseph'),
(2, 3, 1, 58, 'Mwl. Baraka Joseph'),
(2, 4, 1, 41, 'Mwl. Baraka Joseph'),
(2, 5, 1, 90, 'Mwl. Baraka Joseph'),
(2, 1, 2, 78, 'Mwl. Neema Mwamba'),
(2, 2, 2, 65, 'Mwl. Neema Mwamba'),
(2, 3, 2, 70, 'Mwl. Neema Mwamba'),
(2, 4, 2, 55, 'Mwl. Neema Mwamba'),
(2, 5, 2, 82, 'Mwl. Neema Mwamba'),
(2, 1, 3, 81, 'Mwl. Grace Kimaro'),
(2, 1, 4, 74, 'Mwl. Baraka Joseph'),
(2, 1, 5, 79, 'Mwl. Juma Hassan'),
(2, 1, 6, 86, 'Mwl. Sophia Mrosso'),
(2, 1, 7, 73, 'Mwl. Peter Mwalimu'),
(2, 1, 8, 69, 'Mwl. Grace Kimaro'),
(2, 1, 9, 77, 'Mwl. Peter Mwalimu');

-- ----------------------------------------------------------------------------
-- Users & Role-Based Access Control (Admin / Teacher / Student)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'teacher',
  `teacher_id` INT UNSIGNED NULL,
  `student_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_user_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_user_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default seeded accounts:
--   Admin:   admin   / Admin@2026
--   Teacher: baraka  / Teacher@2026
--   Student: amina   / Student@2026
INSERT IGNORE INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `teacher_id`, `student_id`, `is_active`) VALUES
(1, 'Admin Officer',      'admin',  'admin@musabe.ac.tz',       '$2y$10$D8e3uNL/EAXxCZ5sPeuKLew2iHfToV5DPc7m7YyhKPYNvrpLSoWwK', 'admin',   NULL, NULL, 1),
(2, 'Mwl. Baraka Joseph', 'baraka', 'b.joseph@musabe.ac.tz',    '$2y$10$sYplZAsCHa/L.NO16qdpruSzM0UyF/chAbHYpTnV5Emm2O1kan1TO', 'teacher', 1,    NULL, 1),
(3, 'Amina Juma',         'amina',  'mgs-2026-001@musabe.ac.tz','$2y$10$9sKae4hqrUgacP0gRGAcDOAk76fhpIQCb1wIMQ6OmtXScXZDTmtRa', 'student', NULL, 1,    1);

-- ----------------------------------------------------------------------------
-- Teacher Subject Assignments (per specific Form & Stream)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `teacher_subject_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `teacher_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `form_level` ENUM('Form 1', 'Form 2', 'Form 3', 'Form 4') NOT NULL,
  `stream_name` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_teacher_subject_class` (`teacher_id`, `subject_id`, `form_level`, `stream_name`),
  CONSTRAINT `fk_tsa_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tsa_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default sample assignments (Admin can add/remove any combination)
INSERT IGNORE INTO `teacher_subject_assignments` (`teacher_id`, `subject_id`, `form_level`, `stream_name`) VALUES
(1, 1, 'Form 1', 'A'), -- Mwl. Baraka Joseph: Mathematics - Form 1A
(1, 4, 'Form 1', 'A'), -- Mwl. Baraka Joseph: Physics - Form 1A
(2, 2, 'Form 1', 'A'), -- Mwl. Neema Mwamba: English - Form 1A
(2, 2, 'Form 1', 'B'); -- Mwl. Neema Mwamba: English - Form 1B

-- ----------------------------------------------------------------------------
-- Subjects Offered per Class (Form 1–4): Core (Common) vs Optional
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `class_subjects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `form_level` ENUM('Form 1', 'Form 2', 'Form 3', 'Form 4') NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `subject_type` ENUM('core', 'optional') NOT NULL DEFAULT 'core',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_form_subject` (`form_level`, `subject_id`),
  CONSTRAINT `fk_cs_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Optional Subjects Assigned to Individual Students
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_optional_subjects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_student_optional_subject` (`student_id`, `subject_id`),
  CONSTRAINT `fk_sos_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sos_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Tanzania O-Level seed:
-- Forms 1 & 2: all 9 subjects as core (common to all students)
-- Forms 3 & 4: 7 core subjects + Physics & Chemistry as optional
INSERT IGNORE INTO `class_subjects` (`form_level`, `subject_id`, `subject_type`) VALUES
('Form 1', 1, 'core'), ('Form 1', 2, 'core'), ('Form 1', 3, 'core'),
('Form 1', 4, 'core'), ('Form 1', 5, 'core'), ('Form 1', 6, 'core'),
('Form 1', 7, 'core'), ('Form 1', 8, 'core'), ('Form 1', 9, 'core'),
('Form 2', 1, 'core'), ('Form 2', 2, 'core'), ('Form 2', 3, 'core'),
('Form 2', 4, 'core'), ('Form 2', 5, 'core'), ('Form 2', 6, 'core'),
('Form 2', 7, 'core'), ('Form 2', 8, 'core'), ('Form 2', 9, 'core'),
('Form 3', 1, 'core'), ('Form 3', 2, 'core'), ('Form 3', 3, 'core'),
('Form 3', 4, 'optional'), ('Form 3', 5, 'optional'), ('Form 3', 6, 'core'),
('Form 3', 7, 'core'), ('Form 3', 8, 'core'), ('Form 3', 9, 'core'),
('Form 4', 1, 'core'), ('Form 4', 2, 'core'), ('Form 4', 3, 'core'),
('Form 4', 4, 'optional'), ('Form 4', 5, 'optional'), ('Form 4', 6, 'core'),
('Form 4', 7, 'core'), ('Form 4', 8, 'core'), ('Form 4', 9, 'core');

-- Sample optional subject assignments for Form 4 students
INSERT IGNORE INTO `student_optional_subjects` (`student_id`, `subject_id`) VALUES
(11, 4), -- Diana Gabriel (Form 4A): Physics
(11, 5), -- Diana Gabriel (Form 4A): Chemistry
(12, 4); -- Happyness Simon (Form 4B): Physics
