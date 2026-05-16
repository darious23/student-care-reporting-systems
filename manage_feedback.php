<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_staff();

$list = $conn->query(
    "SELECT f.*, u.name FROM feedback f
     LEFT JOIN users u ON f.user_id = u.id
     ORDER BY f.created_at DESC LIMIT 100"
);
$avg = $conn->query("SELECT AVG(rating) AS a FROM feedback WHERE rating IS NOT NULL")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Feedback - Admin</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Student Feedback & Suggestions</h1>
            <p class="page-subtitle">Average rating: <?= $avg['a'] ? number_format((float)$avg['a'], 1) : 'N/A' ?> / 5</p>
        </div>
        <div class="card table-wrap">
            <table>
                <tr><th>Category</th><th>Rating</th><th>Student</th><th>Message</th><th>Date</th></tr>
                <?php while ($f = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['category']) ?></td>
                        <td><?= $f['rating'] ? (int)$f['rating'].'/5' : '—' ?></td>
                        <td><?= $f['is_anonymous'] ? 'Anonymous' : htmlspecialchars($f['name'] ?? '—') ?></td>
                        <td><?= htmlspecialchars(truncate_text($f['message'], 120)) ?></td>
                        <td><?= date('M d, Y', strtotime($f['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>
