-- Student Care & Concern Reporting System
-- Import in phpMyAdmin or run install.php once

CREATE DATABASE IF NOT EXISTS student_care CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_care;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin', 'guidance') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS concerns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL DEFAULT 'Concern Report',
    type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Pending', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Pending',
    admin_response TEXT NULL,
    is_ferpa TINYINT(1) NOT NULL DEFAULT 0,
    ferpa_stage VARCHAR(50) NULL,
    incident_date DATE NULL,
    alleged_violation VARCHAR(120) NULL,
    records_involved TEXT NULL,
    desired_remedy TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS concern_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    concern_id INT NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE,
    INDEX idx_concern_id (concern_id)
);

-- Default admin is created by install.php: admin@aclc.edu / admin123
