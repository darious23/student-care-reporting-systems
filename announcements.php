<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_login();

$res = $conn->query(
    "SELECT a.*, u.name AS author_name FROM announcements a
     LEFT JOIN users u ON a.created_by = u.id
     ORDER BY a.is_pinned DESC, a.created_at DESC LIMIT 30"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Announcements</title>
</head>
<body>
    <?php
    if (is_staff_role($_SESSION['user']['role'] ?? '')) {
        include "includes/admin_nav.php";
    } else {
        include "includes/student_nav.php";
    }
    ?>
    <div class="main">
        <div class="card">
            <h1>Announcements & Notices</h1>
            <p class="page-subtitle">Counseling schedules, events, and important school notices.</p>
        </div>
        <?php while ($a = $res->fetch_assoc()): ?>
            <div class="card announcement-card announcement-card--<?= strtolower($a['category']) ?>">
                <?php if ($a['is_pinned']): ?><span class="badge badge--pinned">Pinned</span><?php endif; ?>
                <span class="badge"><?= htmlspecialchars($a['category']) ?></span>
                <h2><?= htmlspecialchars($a['title']) ?></h2>
                <p><?= nl2br(htmlspecialchars($a['body'])) ?></p>
                <p class="form-hint"><?= date('M d, Y g:i A', strtotime($a['created_at'])) ?>
                    <?php if ($a['author_name']): ?> · <?= htmlspecialchars($a['author_name']) ?><?php endif; ?>
                </p>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
