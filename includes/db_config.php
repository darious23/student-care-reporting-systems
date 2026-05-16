<?php

/**
 * Database connection settings (local XAMPP defaults; override via environment for Docker/production).
 */
function db_settings(): array
{
    $name = getenv('DB_NAME');
    if ($name === false || $name === '') {
        $name = 'student_care';
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        $name = 'student_care';
    }
    $host = getenv('DB_HOST');
    if ($host === false || $host === '') {
        $host = 'localhost';
    }
    $user = getenv('DB_USER');
    if ($user === false || $user === '') {
        $user = 'root';
    }
    $pass = getenv('DB_PASS');
    if ($pass === false) {
        $pass = '';
    }

    return [
        'host' => $host,
        'user' => $user,
        'pass' => $pass,
        'name' => $name,
    ];
}
