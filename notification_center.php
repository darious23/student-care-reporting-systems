<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_login();

$uid = (int) $_SESSION['user']['id'];

if (isset($_GET['read_all'])) {
    $stmt = $conn->prepare("UPDATE in_app_notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    header('Location: notification_center.php');
    exit();
}

if (isset($_GET['read']) && ctype_digit((string) $_GET['read'])) {
    $nid = (int) $_GET['read'];
    $stmt = $conn->prepare("UPDATE in_app_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $nid, $uid);
    $stmt->execute();
    header('Location: notification_center.php');
    exit();
}

$list = $conn->prepare(
    "SELECT * FROM in_app_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100"
);
$list->bind_param('i', $uid);
$list->execute();
$rows = $list->get_result();

$isStaff = is_staff_role($_SESSION['user']['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Notifications</title>
</head>
<body>
    <?php include $isStaff ? "includes/admin_nav.php" : "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <h1 style="margin:0;">Notifications</h1>
            <a href="notification_center.php?read_all=1" class="btn btn-secondary btn-sm">Mark all read</a>
        </div>
        <?php if ($rows->num_rows === 0): ?>
            <div class="card"><p class="form-hint">No notifications yet.</p></div>
        <?php endif; ?>
        <?php while ($n = $rows->fetch_assoc()): ?>
            <div class="card notif-card <?= empty($n['is_read']) ? 'notif-card--unread' : '' ?>">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                    <div>
                        <strong><?= htmlspecialchars($n['title']) ?></strong>
                        <p style="margin:8px 0 0;color:#475569;"><?= nl2br(htmlspecialchars($n['body'] ?? '')) ?></p>
                        <p class="form-hint" style="margin-top:8px;"><?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></p>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
                        <?php if (!empty($n['link_url'])): ?>
                            <a href="<?= htmlspecialchars($n['link_url']) ?>" class="btn btn-primary btn-sm">Open</a>
                        <?php endif; ?>
                        <?php if (empty($n['is_read'])): ?>
                            <a href="notification_center.php?read=<?= (int) $n['id'] ?>" class="btn btn-secondary btn-sm">Mark read</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
