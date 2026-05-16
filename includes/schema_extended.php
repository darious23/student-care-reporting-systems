<?php

function users_role_supports_guidance($conn) {
    $res = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if (!$res) {
        return false;
    }
    $row = $res->fetch_assoc();
    $res->free();
    return $row && stripos($row['Type'] ?? '', 'guidance') !== false;
}

function ensure_extended_schema($conn) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (!users_role_supports_guidance($conn)) {
        @$conn->query(
            "ALTER TABLE users MODIFY COLUMN role ENUM('student','admin','guidance') NOT NULL DEFAULT 'student'"
        );
    }

    $uCreated = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
    if ($uCreated && $uCreated->num_rows === 0) {
        @$conn->query(
            "ALTER TABLE users ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP"
        );
    }
    if ($uCreated) {
        $uCreated->free();
    }

    $queries = [
        "CREATE TABLE IF NOT EXISTS chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_user_id INT NOT NULL,
            sender_user_id INT NOT NULL,
            body TEXT NOT NULL,
            is_read_by_student TINYINT(1) NOT NULL DEFAULT 0,
            is_read_by_staff TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_student_chat (student_user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS counseling_slots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slot_date DATE NOT NULL,
            time_start TIME NOT NULL,
            time_end TIME NOT NULL,
            counselor_name VARCHAR(100) NOT NULL DEFAULT 'Guidance Counselor',
            location VARCHAR(150) DEFAULT 'Guidance Office',
            max_bookings INT NOT NULL DEFAULT 1,
            booked_count INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_slot_date (slot_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            slot_id INT NOT NULL,
            concern_type VARCHAR(80) NOT NULL,
            status ENUM('Pending','Approved','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
            student_notes TEXT NULL,
            confidential_notes TEXT NULL,
            reminder_sent TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (slot_id) REFERENCES counseling_slots(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS emergency_alerts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            alert_type ENUM('Violence','Harassment','Emergency','Safety Threat') NOT NULL,
            location_info VARCHAR(200) NULL,
            classroom VARCHAR(100) NULL,
            description TEXT NULL,
            status ENUM('New','Acknowledged','Resolved') NOT NULL DEFAULT 'New',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            category VARCHAR(80) NOT NULL,
            rating TINYINT UNSIGNED NULL,
            message TEXT NOT NULL,
            is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS mood_checkins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            mood_score TINYINT UNSIGNED NOT NULL,
            stress_level TINYINT UNSIGNED NOT NULL,
            notes TEXT NULL,
            is_high_risk TINYINT(1) NOT NULL DEFAULT 0,
            checkin_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY uq_user_date (user_id, checkin_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            category ENUM('General','Counseling','Emergency','Event') NOT NULL DEFAULT 'General',
            created_by INT NULL,
            is_pinned TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS registration_otps (
            email VARCHAR(100) NOT NULL PRIMARY KEY,
            otp_hash VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            INDEX idx_otp_expires (expires_at),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS in_app_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type VARCHAR(40) NOT NULL,
            title VARCHAR(200) NOT NULL,
            body TEXT NULL,
            link_url VARCHAR(255) NULL,
            ref_id INT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_notif_user_read (user_id, is_read, created_at DESC)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS guidance_surveys (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            question_text TEXT NOT NULL,
            created_by INT NULL,
            is_open TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS guidance_survey_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            survey_id INT NOT NULL,
            user_id INT NOT NULL,
            response_text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (survey_id) REFERENCES guidance_surveys(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY uq_survey_student (survey_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $sql) {
        @$conn->query($sql);
    }
}

function counseling_concern_types() {
    return [
        'Academic stress',
        'Mental health',
        'Family problems',
        'Bullying',
        'Career advice',
    ];
}

function feedback_categories() {
    return [
        'Cafeteria',
        'Facilities',
        'Teacher feedback',
        'Guidance services',
        'General suggestion',
    ];
}

function emergency_alert_types() {
    return ['Violence', 'Harassment', 'Emergency', 'Safety Threat'];
}
