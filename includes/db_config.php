<?php

/**
 * Database connection settings (local XAMPP defaults; override via environment for Docker/production).
 *
 * Supports:
 * - DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT
 * - Railway MySQL: MYSQLHOST, MYSQLUSER, MYSQLPASSWORD, MYSQLDATABASE, MYSQLPORT
 * - Aliases: MYSQL_HOST, MYSQL_USER, MYSQL_PASSWORD, MYSQL_DATABASE
 */
function db_settings(): array
{
    $host = getenv('DB_HOST');
    if ($host === false || $host === '') {
        $host = getenv('MYSQLHOST');
    }
    if ($host === false || $host === '') {
        $host = getenv('MYSQL_HOST');
    }
    if ($host === false || $host === '') {
        $host = 'localhost';
    }

    $user = getenv('DB_USER');
    if ($user === false || $user === '') {
        $user = getenv('MYSQLUSER');
    }
    if ($user === false || $user === '') {
        $user = getenv('MYSQL_USER');
    }
    if ($user === false || $user === '') {
        $user = 'root';
    }

    $pass = getenv('DB_PASS');
    if ($pass === false) {
        $p = getenv('MYSQLPASSWORD');
        if ($p !== false) {
            $pass = $p;
        }
    }
    if ($pass === false) {
        $p = getenv('MYSQL_PASSWORD');
        if ($p !== false) {
            $pass = $p;
        }
    }
    if ($pass === false) {
        $pass = '';
    }

    $name = getenv('DB_NAME');
    if ($name === false || $name === '') {
        $name = getenv('MYSQLDATABASE');
    }
    if ($name === false || $name === '') {
        $name = getenv('MYSQL_DATABASE');
    }
    if ($name === false || $name === '') {
        $name = 'student_care';
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        $name = 'student_care';
    }

    $port = 3306;
    $portEnv = getenv('DB_PORT');
    if (($portEnv === false || $portEnv === '') && getenv('MYSQLPORT') !== false) {
        $portEnv = getenv('MYSQLPORT');
    }
    if ($portEnv !== false && $portEnv !== '' && ctype_digit((string) $portEnv)) {
        $port = (int) $portEnv;
    }
    if ($port <= 0 || $port > 65535) {
        $port = 3306;
    }

    return [
        'host' => $host,
        'user' => $user,
        'pass' => $pass,
        'name' => $name,
        'port' => $port,
    ];
}
