<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$error = '';

if ($_POST && trim($_POST['body'] ?? '') !== '') {
    $body = trim($_POST['body']);
    $stmt = $conn->prepare(
        "INSERT INTO chat_messages (student_user_id, sender_user_id, body, is_read_by_student, is_read_by_staff)
         VALUES (?, ?, ?, 1, 0)"
    );
    $stmt->bind_param('iis', $uid, $uid, $body);
    $stmt->execute();
    header('Location: messages.php');
    exit();
}

$conn->query("UPDATE chat_messages SET is_read_by_student=1 WHERE student_user_id=$uid AND sender_user_id != $uid");

$stmt = $conn->prepare(
    "SELECT cm.*, u.name AS sender_name, u.role AS sender_role
     FROM chat_messages cm
     JOIN users u ON cm.sender_user_id = u.id
     WHERE cm.student_user_id = ?
     ORDER BY cm.created_at ASC"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$messages = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Chat with Guidance - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Chat with Guidance Office</h1>
            <p class="page-subtitle">Private messages with counselors or admins about your concerns.</p>
            <div class="chat-box" id="chatBox">
                <?php if ($messages->num_rows === 0): ?>
                    <p class="empty-cell">No messages yet. Say hello or ask about your case.</p>
                <?php endif; ?>
                <?php while ($m = $messages->fetch_assoc()): ?>
                    <?php $mine = (int) $m['sender_user_id'] === $uid; ?>
                    <div class="chat-bubble <?= $mine ? 'chat-bubble--mine' : 'chat-bubble--staff' ?>">
                        <strong><?= $mine ? 'You' : htmlspecialchars($m['sender_name']) ?></strong>
                        <p><?= nl2br(htmlspecialchars($m['body'])) ?></p>
                        <span class="chat-time"><?= date('M d, g:i A', strtotime($m['created_at'])) ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
            <form method="POST" class="chat-form">
                <textarea name="body" rows="2" placeholder="Type your message…" required></textarea>
                <button type="submit" class="btn btn-primary">Send</button>
            </form>
        </div>
    </div>
    <script>document.getElementById('chatBox')?.scrollTo(0, 99999);</script>
</body>
</html>
