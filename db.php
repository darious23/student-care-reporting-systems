<?php
require_once __DIR__ . '/includes/db_config.php';

$p = db_settings();
$conn = new mysqli($p['host'], $p['user'], $p['pass'], $p['name'], $p['port']);
if ($conn->connect_error) {
    die("Connection failed. Start XAMPP MySQL and run <a href='install.php'>install.php</a> once.");
}
$conn->set_charset("utf8mb4");

if (file_exists(__DIR__ . '/includes/migrate.php')) {
    require_once __DIR__ . '/includes/migrate.php';
    ensure_concerns_schema($conn);
}
if (file_exists(__DIR__ . '/includes/formal_complaint.php')) {
    require_once __DIR__ . '/includes/formal_complaint.php';
}
if (file_exists(__DIR__ . '/includes/uploads.php')) {
    require_once __DIR__ . '/includes/uploads.php';
    ensure_attachments_schema($conn);
}
if (file_exists(__DIR__ . '/includes/schema_extended.php')) {
    require_once __DIR__ . '/includes/schema_extended.php';
    ensure_extended_schema($conn);
}
