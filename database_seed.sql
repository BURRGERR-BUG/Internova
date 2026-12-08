CREATE DATABASE IF NOT EXISTS ojt_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ojt_manager;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('student','mentor','admin') NOT NULL DEFAULT 'student',
 active BOOLEAN NOT NULL DEFAULT TRUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX ix_role_active(role,active)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS placements (
 student_id INT UNSIGNED PRIMARY KEY, mentor_id INT UNSIGNED NULL,
 agency VARCHAR(160) NOT NULL DEFAULT '', required_hours SMALLINT UNSIGNED NOT NULL DEFAULT 500,
 start_date DATE NULL, end_date DATE NULL,
 FOREIGN KEY(student_id) REFERENCES users(id), FOREIGN KEY(mentor_id) REFERENCES users(id),
 INDEX ix_mentor(mentor_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS daily_logs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL,
 work_date DATE NOT NULL, clock_in DATETIME NOT NULL, clock_out DATETIME NULL,
 tasks TEXT NOT NULL, status ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
 reviewer_id INT UNSIGNED NULL, feedback VARCHAR(500) NOT NULL DEFAULT '',
 reviewed_at DATETIME NULL, UNIQUE KEY uq_student_day(student_id,work_date),
 FOREIGN KEY(student_id) REFERENCES users(id), FOREIGN KEY(reviewer_id) REFERENCES users(id),
 INDEX ix_status(status,work_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reports (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL,
 week_start DATE NOT NULL, title VARCHAR(160) NOT NULL, original_name VARCHAR(255) NOT NULL,
 storage_name CHAR(68) NOT NULL UNIQUE, size_bytes INT UNSIGNED NOT NULL,
 status ENUM('pending','graded') NOT NULL DEFAULT 'pending', grade DECIMAL(5,2) NULL,
 feedback VARCHAR(500) NOT NULL DEFAULT '', reviewer_id INT UNSIGNED NULL,
 submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL,
 UNIQUE KEY uq_student_week(student_id,week_start),
 FOREIGN KEY(student_id) REFERENCES users(id), FOREIGN KEY(reviewer_id) REFERENCES users(id),
 INDEX ix_report_status(status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id INT UNSIGNED NOT NULL,
 action VARCHAR(80) NOT NULL, target VARCHAR(120) NOT NULL, details VARCHAR(500) NOT NULL DEFAULT '',
 ip_address VARCHAR(45) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(actor_id) REFERENCES users(id), INDEX ix_audit_time(created_at)
) ENGINE=InnoDB;
-- Non-destructive upgrade. Back up the existing database before importing.
-- Select your existing database in phpMyAdmin first.
CREATE TABLE IF NOT EXISTS milestones (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(160) NOT NULL, description TEXT NOT NULL, due_date DATE NOT NULL,
 creator_id INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(creator_id) REFERENCES users(id), INDEX ix_milestone_due(due_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS milestone_assignments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, milestone_id INT UNSIGNED NOT NULL,
 student_id INT UNSIGNED NOT NULL,
 UNIQUE KEY uq_milestone_student(milestone_id,student_id), INDEX ix_assignment_student(student_id),
 FOREIGN KEY(milestone_id) REFERENCES milestones(id), FOREIGN KEY(student_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS milestone_submissions (
 assignment_id INT UNSIGNED PRIMARY KEY, original_name VARCHAR(255) NOT NULL,
 storage_name CHAR(68) NOT NULL UNIQUE, size_bytes INT UNSIGNED NOT NULL,
 notes TEXT NOT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 grade DECIMAL(5,2) NULL, feedback VARCHAR(500) NOT NULL DEFAULT '', reviewer_id INT UNSIGNED NULL,
 submitted_at DATETIME NOT NULL, reviewed_at DATETIME NULL,
 FOREIGN KEY(assignment_id) REFERENCES milestone_assignments(id), FOREIGN KEY(reviewer_id) REFERENCES users(id),
 INDEX ix_milestone_status(status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS api_rate_limits (
 bucket_key CHAR(64) PRIMARY KEY, window_start BIGINT UNSIGNED NOT NULL,
 hits INT UNSIGNED NOT NULL, INDEX ix_rate_window(window_start)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS security_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id INT UNSIGNED NULL,
 action VARCHAR(50) NOT NULL, route VARCHAR(160) NOT NULL, ip_address VARCHAR(45) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(actor_id) REFERENCES users(id), INDEX ix_security_time(created_at)
) ENGINE=InnoDB;
