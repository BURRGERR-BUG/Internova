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

CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX ix_password_reset_user(user_id),
    INDEX ix_password_reset_expiry(expires_at)
) ENGINE=InnoDB;

