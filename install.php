<?php
/**
 * One-time setup: creates database, tables, and default admin.
 * Visit once in browser, then delete or restrict access in production.
 */
require_once __DIR__ . '/includes/db_config.php';

$p = db_settings();
$conn = @new mysqli($p['host'], $p['user'], $p['pass'], $p['name'], $p['port']);
if ($conn->connect_error) {
    $conn = new mysqli($p['host'], $p['user'], $p['pass'], '', $p['port']);
    if ($conn->connect_error) {
        die('MySQL connection failed: ' . htmlspecialchars($conn->connect_error));
    }
    $safeDb = $p['name'];
    $conn->query(
        "CREATE DATABASE IF NOT EXISTS `$safeDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $conn->select_db($safeDb);
}

$sql = file_get_contents(__DIR__ . '/database.sql');
$statements = array_filter(array_map('trim', explode(';', $sql)));
$messages = [];

foreach ($statements as $statement) {
    if ($statement === '' || stripos($statement, 'CREATE DATABASE') === 0 || stripos($statement, 'USE ') === 0) {
        continue;
    }
    if ($conn->query($statement)) {
        $messages[] = 'OK: ' . substr(str_replace(["\n", "\r"], ' ', $statement), 0, 60) . '…';
    } else {
        $messages[] = 'Skip/Note: ' . $conn->error;
    }
}

$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES ('System Admin', 'admin@aclc.edu', ?, 'admin') ON DUPLICATE KEY UPDATE password = VALUES(password), role = 'admin'");
$stmt->bind_param("s", $adminHash);
$stmt->execute();
$messages[] = 'Admin ready: admin@aclc.edu / admin123';

$guidanceHash = password_hash('guidance123', PASSWORD_DEFAULT);
$gstmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES ('Guidance Counselor', 'guidance@aclc.edu', ?, 'guidance') ON DUPLICATE KEY UPDATE password = VALUES(password), role = 'guidance'");
$gstmt->bind_param("s", $guidanceHash);
$gstmt->execute();
$messages[] = 'Guidance login: guidance@aclc.edu / guidance123';

require_once __DIR__ . '/includes/migrate.php';
ensure_concerns_schema($conn);
$messages[] = 'Schema migration applied (if needed).';

require_once __DIR__ . '/includes/uploads.php';
ensure_attachments_schema($conn);
$messages[] = 'Photo attachments table ready.';

require_once __DIR__ . '/includes/schema_extended.php';
ensure_extended_schema($conn);
$messages[] = 'Extended features (chat, appointments, mood, etc.) ready.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="style.css">
    <title>Install - Student Care</title>
</head>
<body class="auth-page">
    <div class="card auth-card" style="max-width:520px;">
        <h1>Setup Complete</h1>
        <p>Database <strong><?= htmlspecialchars($p['name']) ?></strong> is ready.</p>
        <ul style="font-size:0.85rem;color:#475569;">
            <?php foreach ($messages as $m): ?>
                <li><?= htmlspecialchars($m) ?></li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Admin login:</strong> admin@aclc.edu / admin123</p>
        <a href="login.php" class="btn btn-primary btn-block" style="text-align:center;display:block;margin-top:20px;">Go to Login</a>
    </div>
</body>
</html>
