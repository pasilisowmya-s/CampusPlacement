-- ============================================================================
-- Campus Placement Management System - Complete MySQL Database
-- Compatible with XAMPP / MariaDB / MySQL 5.7+ & phpMyAdmin
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `campus_placement`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campus_placement`;

-- Drop existing tables in reverse dependency order for clean re-import
DROP TABLE IF EXISTS `application_history`;
DROP TABLE IF EXISTS `interviews`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `placement_officers`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Table: users (Core authentication table for all 4 roles)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'company', 'admin', 'placement_officer') NOT NULL,
  `status` ENUM('active', 'pending', 'rejected', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table: students (Academic and profile details for student users)
-- ----------------------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `roll_number` VARCHAR(40) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `department` VARCHAR(80) NOT NULL,
  `year_of_study` VARCHAR(30) NOT NULL,
  `cgpa` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `graduation_year` INT(4) NOT NULL,
  `skills` VARCHAR(255) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_user_id` (`user_id`),
  UNIQUE KEY `uq_students_roll` (`roll_number`),
  KEY `idx_students_dept` (`department`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table: companies (Company profile and approval status)
-- ----------------------------------------------------------------------------
CREATE TABLE `companies` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `company_name` VARCHAR(150) NOT NULL,
  `contact_number` VARCHAR(20) NOT NULL,
  `website` VARCHAR(200) DEFAULT NULL,
  `industry` VARCHAR(100) DEFAULT 'Information Technology',
  `location` VARCHAR(120) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_companies_user_id` (`user_id`),
  KEY `idx_companies_status` (`approval_status`),
  CONSTRAINT `fk_companies_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table: placement_officers (Training & Placement Officer profile records)
-- ----------------------------------------------------------------------------
CREATE TABLE `placement_officers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `employee_id` VARCHAR(40) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `department` VARCHAR(100) NOT NULL DEFAULT 'Training & Placement Cell',
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Placement Officer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_officers_user_id` (`user_id`),
  UNIQUE KEY `uq_officers_emp_id` (`employee_id`),
  CONSTRAINT `fk_officers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Table: jobs (Job postings created by companies, verified by admin/officer)
-- ----------------------------------------------------------------------------
CREATE TABLE `jobs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `salary_package` VARCHAR(80) NOT NULL,
  `location` VARCHAR(120) NOT NULL,
  `job_type` ENUM('Full-Time', 'Internship', 'Part-Time') NOT NULL DEFAULT 'Full-Time',
  `eligibility_criteria` TEXT NOT NULL,
  `eligible_departments` VARCHAR(200) NOT NULL DEFAULT 'All Departments',
  `min_cgpa` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `deadline` DATE NOT NULL,
  `verification_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_company` (`company_id`),
  KEY `idx_jobs_status` (`verification_status`, `is_active`),
  CONSTRAINT `fk_jobs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Table: applications (Student job applications and current status)
-- ----------------------------------------------------------------------------
CREATE TABLE `applications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `job_id` INT(11) NOT NULL,
  `student_id` INT(11) NOT NULL,
  `cover_note` TEXT DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected') NOT NULL DEFAULT 'Applied',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_student` (`job_id`, `student_id`),
  KEY `idx_applications_status` (`status`),
  CONSTRAINT `fk_applications_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_applications_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Table: interviews (Interview schedules and outcomes per application)
-- ----------------------------------------------------------------------------
CREATE TABLE `interviews` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `application_id` INT(11) NOT NULL,
  `interview_date` DATE NOT NULL,
  `interview_time` TIME NOT NULL,
  `mode` ENUM('Online', 'Offline') NOT NULL DEFAULT 'Online',
  `venue_or_link` VARCHAR(255) NOT NULL,
  `round_name` VARCHAR(100) NOT NULL DEFAULT 'Technical Round 1',
  `instructions` TEXT DEFAULT NULL,
  `result_status` ENUM('Scheduled', 'Completed', 'Passed', 'Failed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
  `scheduled_by_role` VARCHAR(30) NOT NULL DEFAULT 'company',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_interviews_app` (`application_id`),
  KEY `idx_interviews_date` (`interview_date`),
  CONSTRAINT `fk_interviews_application` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Table: announcements (Campus placement notices & drive alerts)
-- ----------------------------------------------------------------------------
CREATE TABLE `announcements` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `audience` ENUM('all', 'students', 'companies') NOT NULL DEFAULT 'all',
  `posted_by` INT(11) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_audience` (`audience`, `is_active`),
  CONSTRAINT `fk_announcements_user` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Table: application_history (Audit trail of application status transitions)
-- ----------------------------------------------------------------------------
CREATE TABLE `application_history` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `application_id` INT(11) NOT NULL,
  `old_status` VARCHAR(40) DEFAULT NULL,
  `new_status` VARCHAR(40) NOT NULL,
  `changed_by` INT(11) DEFAULT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_app` (`application_id`),
  CONSTRAINT `fk_history_application` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DEMO DATA INSERTION (All passwords hashed with bcrypt $2y$10$)
--   Admin:             admin@campusplacement.edu     / Admin@123
--   Placement Officer: officer@campusplacement.edu   / Officer@123
--   Student (Main):    student@campusplacement.edu   / Student@123
--   Company (Main):    company@techvista.com         / Company@123
-- ============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'Dr. Rajesh Sharma', 'admin@campusplacement.edu', '$2y$10$dHN4p7bN3iL6DyzjliKYzu06GNROoRqvnFp1IYjc7jm2n4.hBYu2S', 'admin', 'active'),
(2, 'Prof. Meera Nair', 'officer@campusplacement.edu', '$2y$10$toT8wu2sG.7vjeXYVtMoyus725cqIRrvlJc8FBGWjAx5oGekwIlDu', 'placement_officer', 'active'),
(3, 'Aarav Patel', 'student@campusplacement.edu', '$2y$10$XRmRKJ2fNjnO5DHwgtun0eiNRdlaWgtJN7vjkKzv5d1YPXN1ZndGC', 'student', 'active'),
(4, 'Priya Verma', 'priya.verma@campusplacement.edu', '$2y$10$XRmRKJ2fNjnO5DHwgtun0eiNRdlaWgtJN7vjkKzv5d1YPXN1ZndGC', 'student', 'active'),
(5, 'Rohan Das', 'rohan.das@campusplacement.edu', '$2y$10$XRmRKJ2fNjnO5DHwgtun0eiNRdlaWgtJN7vjkKzv5d1YPXN1ZndGC', 'student', 'active'),
(6, 'Sneha Iyer', 'sneha.iyer@campusplacement.edu', '$2y$10$XRmRKJ2fNjnO5DHwgtun0eiNRdlaWgtJN7vjkKzv5d1YPXN1ZndGC', 'student', 'active'),
(7, 'Kabir Singh', 'kabir.singh@campusplacement.edu', '$2y$10$XRmRKJ2fNjnO5DHwgtun0eiNRdlaWgtJN7vjkKzv5d1YPXN1ZndGC', 'student', 'active'),
(8, 'TechVista Solutions HR', 'company@techvista.com', '$2y$10$mp44r87TiY5cT9O8ecBxceL1NYI7do1Hxc5mWYhtrI6r7FrO5jXHW', 'company', 'active'),
(9, 'CloudNex Systems HR', 'hr@cloudnex.io', '$2y$10$mp44r87TiY5cT9O8ecBxceL1NYI7do1Hxc5mWYhtrI6r7FrO5jXHW', 'company', 'active'),
(10, 'AIForge Labs Talent', 'careers@aiforge.in', '$2y$10$mp44r87TiY5cT9O8ecBxceL1NYI7do1Hxc5mWYhtrI6r7FrO5jXHW', 'company', 'active'),
(11, 'FinPulse Analytics HR', 'talent@finpulse.com', '$2y$10$mp44r87TiY5cT9O8ecBxceL1NYI7do1Hxc5mWYhtrI6r7FrO5jXHW', 'company', 'pending');

INSERT INTO `placement_officers` (`id`, `user_id`, `employee_id`, `phone`, `department`, `designation`) VALUES
(1, 2, 'TPO-2026-01', '9876501122', 'Training & Placement Cell', 'Senior Training & Placement Officer');

INSERT INTO `students` (`id`, `user_id`, `roll_number`, `phone`, `department`, `year_of_study`, `cgpa`, `graduation_year`, `skills`, `address`, `resume_path`, `is_verified`) VALUES
(1, 3, '23AIML001', '9876543210', 'CSE (AI & ML)', '4th Year', 8.75, 2027, 'Python, Machine Learning, PHP, MySQL, HTML, CSS, JavaScript', 'Hostel Block A, University Campus', NULL, 1),
(2, 4, '23CSE014', '9876543211', 'Computer Science (CSE)', '4th Year', 9.10, 2027, 'Java, Spring, SQL, Data Structures, Web Development', 'Sector 12, Academic Enclave', NULL, 1),
(3, 5, '23AIML022', '9876543212', 'CSE (AI & ML)', '4th Year', 7.45, 2027, 'Python, Pandas, Power BI, SQL, TensorFlow', '24 Park Avenue, City Center', NULL, 1),
(4, 6, '23IT008', '9876543213', 'Information Technology (IT)', '4th Year', 8.25, 2027, 'PHP, MySQL, JavaScript, Linux, Git, Networking', '19 Green Park Road', NULL, 1),
(5, 7, '23ECE031', '9876543214', 'Electronics (ECE)', '3rd Year', 6.85, 2028, 'C, Embedded Systems, Python, IoT Basics', '42 Lakeview Colony', NULL, 0);

INSERT INTO `companies` (`id`, `user_id`, `company_name`, `contact_number`, `website`, `industry`, `location`, `description`, `approval_status`) VALUES
(1, 8, 'TechVista Solutions Pvt. Ltd.', '080-41234567', 'https://techvista.example.com', 'Software & AI Services', 'Bengaluru', 'TechVista Solutions builds enterprise AI assistants, cloud applications, and scalable web platforms for global clients. We actively hire B.Tech CSE and AI/ML graduates.', 'approved'),
(2, 9, 'CloudNex Systems', '040-23456789', 'https://cloudnex.example.io', 'Cloud Infrastructure & Data', 'Hyderabad', 'CloudNex Systems specializes in cloud automation, DevOps pipelines, and business intelligence platforms with structured campus mentorship programs.', 'approved'),
(3, 10, 'AIForge Labs', '020-67891234', 'https://aiforge.example.in', 'Artificial Intelligence R&D', 'Pune', 'AIForge Labs is an applied machine learning research company developing computer vision and NLP models for healthcare and fintech.', 'approved'),
(4, 11, 'FinPulse Analytics', '022-45678901', 'https://finpulse.example.com', 'FinTech & Data Analytics', 'Mumbai', 'FinPulse Analytics delivers predictive risk modeling and real-time analytics solutions for modern banking institutions.', 'pending');

INSERT INTO `jobs` (`id`, `company_id`, `title`, `description`, `salary_package`, `location`, `job_type`, `eligibility_criteria`, `eligible_departments`, `min_cgpa`, `deadline`, `verification_status`, `is_active`) VALUES
(1, 1, 'Junior AI/ML Engineer', 'Work with our applied AI team to build, train, and deploy supervised machine learning models and intelligent REST services. Mentorship and full-time onboarding included.', '9.5 LPA', 'Bengaluru', 'Full-Time', 'B.Tech CSE or AI & ML final year students with no active backlogs, strong Python and ML fundamentals.', 'CSE (AI & ML), Computer Science (CSE)', 7.50, '2027-05-30', 'approved', 1),
(2, 1, 'Full Stack PHP & Web Developer', 'Design and maintain responsive web portals using HTML5, CSS3, JavaScript, PHP, and MySQL databases with focus on clean UI and security.', '6.5 LPA', 'Bengaluru / Hybrid', 'Full-Time', 'Open to CSE, AI & ML, and IT students with strong database and web development skills.', 'All Departments', 7.00, '2027-06-15', 'approved', 1),
(3, 2, 'Cloud & DevOps Intern', '6-month paid internship with pre-placement offer (PPO) opportunity. Learn Linux administration, CI/CD automation, and cloud monitoring.', '35,000 / Month', 'Hyderabad', 'Internship', 'Strong foundation in operating systems, Git, and scripting. Minimum 7.20 CGPA required.', 'CSE (AI & ML), Computer Science (CSE), Information Technology (IT)', 7.20, '2027-04-30', 'approved', 1),
(4, 3, 'Machine Learning Research Intern', 'Assist senior researchers in NLP and Computer Vision model evaluation, dataset curation, and experimentation.', '40,000 / Month', 'Pune', 'Internship', 'Minimum 8.00 CGPA. Prior academic project in Machine Learning or Deep Learning preferred.', 'CSE (AI & ML), Computer Science (CSE)', 8.00, '2027-05-20', 'approved', 1),
(5, 2, 'Data Analyst Trainee', 'Analyze structured datasets, write optimized SQL queries, and create clear management dashboards for enterprise clients.', '6.0 LPA', 'Remote / Hyderabad', 'Full-Time', 'Open to all engineering branches with minimum 6.50 CGPA and strong SQL/Excel knowledge.', 'All Departments', 6.50, '2027-06-30', 'approved', 1),
(6, 3, 'Backend Software Engineer', 'Build high-throughput backend APIs and database schemas for AI inference pipelines.', '8.5 LPA', 'Pune', 'Full-Time', 'Minimum 7.80 CGPA with strong DSA and database design skills.', 'CSE (AI & ML), Computer Science (CSE), Information Technology (IT)', 7.80, '2027-06-10', 'pending', 1);

INSERT INTO `applications` (`id`, `job_id`, `student_id`, `cover_note`, `resume_path`, `status`, `remarks`) VALUES
(1, 1, 1, 'Passionate AI & ML undergraduate with hands-on experience in Scikit-learn, Python, and NLP mini projects.', NULL, 'Interview Scheduled', 'Strong ML project portfolio. Cleared aptitude screening.'),
(2, 2, 1, 'Experienced in PHP, MySQL, HTML5, CSS3, and responsive dashboard development.', NULL, 'Shortlisted', 'Shortlisted for technical evaluation.'),
(3, 4, 2, 'Top academic performer with deep interest in machine learning and Java/Python pipelines.', NULL, 'Selected', 'Excellent performance in final technical & HR rounds!'),
(4, 1, 3, 'Completed coursework in Machine Learning and data analysis.', NULL, 'Rejected', 'Technical screening score below cutoff for this drive.'),
(5, 3, 4, 'Strong Linux, networking, and scripting background from academic labs.', NULL, 'Interview Scheduled', 'Scheduled for DevOps technical discussion.'),
(6, 5, 1, 'Proficient in SQL queries, Python data analysis, and dashboard visualization.', NULL, 'Applied', 'Application submitted and awaiting company review.');

INSERT INTO `interviews` (`id`, `application_id`, `interview_date`, `interview_time`, `mode`, `venue_or_link`, `round_name`, `instructions`, `result_status`, `scheduled_by_role`) VALUES
(1, 1, '2027-02-18', '10:30:00', 'Online', 'https://meet.google.com/techvista-aiml-round1', 'Technical Round 1', 'Keep your college ID card, resume PDF, and project source code ready for screen sharing.', 'Scheduled', 'company'),
(2, 5, '2027-02-20', '14:00:00', 'Offline', 'Placement Cell Seminar Hall - Block B, Room 204', 'Technical & System Round', 'Report 15 minutes early in formal attire with two printed copies of your resume.', 'Scheduled', 'placement_officer'),
(3, 3, '2027-01-25', '11:00:00', 'Online', 'https://meet.google.com/aiforge-final-hr', 'Final HR & Technical Panel', 'Final selection interview with Research Lead and HR Manager.', 'Passed', 'company');

INSERT INTO `announcements` (`id`, `title`, `message`, `audience`, `posted_by`, `is_active`) VALUES
(1, 'Campus Placement Drive 2026-27 Officially Open', 'Welcome to the Campus Placement Portal! Final-year students are advised to complete their academic profiles and upload updated PDF resumes before applying to upcoming drives.', 'all', 2, 1),
(2, 'TechVista Solutions Pre-Placement Talk', 'TechVista Solutions will conduct an online Pre-Placement Talk on 10th February at 3:00 PM covering roles in AI/ML and Full Stack Web Development. Eligible students must attend.', 'students', 2, 1),
(3, 'Mandatory Profile & CGPA Verification Notice', 'Students whose profile verification is pending should verify their roll number and latest semester CGPA with the Training & Placement Office.', 'students', 1, 1),
(4, 'Guidelines for Recruiting Partner Companies', 'Partner companies are requested to submit job descriptions and minimum CGPA criteria at least 7 days prior to the campus drive for timely officer verification.', 'companies', 1, 1);

INSERT INTO `application_history` (`application_id`, `old_status`, `new_status`, `changed_by`, `note`) VALUES
(1, NULL, 'Applied', 3, 'Student submitted job application.'),
(1, 'Applied', 'Shortlisted', 8, 'Shortlisted after initial resume review.'),
(1, 'Shortlisted', 'Interview Scheduled', 8, 'Technical Round 1 scheduled on 2027-02-18.'),
(2, NULL, 'Applied', 3, 'Student submitted job application.'),
(2, 'Applied', 'Shortlisted', 8, 'Shortlisted for technical evaluation.'),
(3, NULL, 'Applied', 4, 'Student submitted job application.'),
(3, 'Applied', 'Shortlisted', 10, 'Shortlisted based on academic & ML background.'),
(3, 'Shortlisted', 'Interview Scheduled', 10, 'Final interview scheduled.'),
(3, 'Interview Scheduled', 'Selected', 10, 'Candidate selected and offer letter initiated.'),
(4, NULL, 'Applied', 5, 'Student submitted job application.'),
(4, 'Applied', 'Rejected', 8, 'Did not meet technical round cutoff.'),
(5, NULL, 'Applied', 6, 'Student submitted job application.'),
(5, 'Applied', 'Interview Scheduled', 2, 'Interview scheduled by Placement Officer.'),
(6, NULL, 'Applied', 3, 'Student submitted job application.');

COMMIT;

