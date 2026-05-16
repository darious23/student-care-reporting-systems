<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_staff();

$staffId = (int) $_SESSION['user']['id'];

if ($_POST) {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $cat = $_POST['category'] ?? 'General';
    $pin = isset($_POST['is_pinned']) ? 1 : 0;
    $allowed = ['General','Counseling','Emergency','Event'];
    if ($title && $body && in_array($cat, $allowed, true)) {
        $stmt = $conn->prepare(
            "INSERT INTO announcements (title, body, category, created_by, is_pinned) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param('sssii', $title, $body, $cat, $staffId, $pin);
        $stmt->execute();
    }
    header('Location: manage_announcements.php');
    exit();
}

$list = $conn->query("SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Announcements - Admin</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Announcements & Notifications</h1>
            <form method="POST" class="form-stack" style="max-width:640px;margin-top:16px;">
                <label>Title</label>
                <input type="text" name="title" required>
                <label>Category</label>
                <select name="category">
                    <option>General</option>
                    <option>Counseling</option>
                    <option>Emergency</option>
                    <option>Event</option>
                </select>
                <label>Message</label>
                <textarea name="body" rows="4" required></textarea>
                <label><input type="checkbox" name="is_pinned" value="1"> Pin to top</label>
                <button type="submit" class="btn btn-primary">Publish</button>
            </form>
        </div>
        <?php while ($a = $list->fetch_assoc()): ?>
            <div class="card">
                <span class="badge"><?= htmlspecialchars($a['category']) ?></span>
                <h2><?= htmlspecialchars($a['title']) ?></h2>
                <p><?= nl2br(htmlspecialchars($a['body'])) ?></p>
                <p class="form-hint"><?= date('M d, Y', strtotime($a['created_at'])) ?></p>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
