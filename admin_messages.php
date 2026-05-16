<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_staff();

$staffId = (int) $_SESSION['user']['id'];
$studentId = (int) ($_GET['student_id'] ?? 0);

if ($_POST && $studentId > 0 && trim($_POST['body'] ?? '') !== '') {
    $body = trim($_POST['body']);
    $stmt = $conn->prepare(
        "INSERT INTO chat_messages (student_user_id, sender_user_id, body, is_read_by_student, is_read_by_staff)
         VALUES (?, ?, ?, 0, 1)"
    );
    $stmt->bind_param('iis', $studentId, $staffId, $body);
    $stmt->execute();
    header('Location: admin_messages.php?student_id=' . $studentId);
    exit();
}

$threads = $conn->query(
    "SELECT u.id, u.name, u.email,
            (SELECT body FROM chat_messages WHERE student_user_id=u.id ORDER BY id DESC LIMIT 1) AS last_msg,
            (SELECT COUNT(*) FROM chat_messages WHERE student_user_id=u.id AND is_read_by_staff=0
             AND sender_user_id=u.id) AS unread
     FROM users u
     WHERE u.role='student'
       AND u.id IN (SELECT DISTINCT student_user_id FROM chat_messages)
     ORDER BY unread DESC, u.name ASC"
);

if ($studentId > 0) {
    $conn->query("UPDATE chat_messages SET is_read_by_staff=1 WHERE student_user_id=$studentId AND sender_user_id=$studentId");
    $stu = $conn->query("SELECT name, email FROM users WHERE id=$studentId")->fetch_assoc();
    $msgs = $conn->query(
        "SELECT cm.*, u.name AS sender_name FROM chat_messages cm
         JOIN users u ON cm.sender_user_id=u.id
         WHERE cm.student_user_id=$studentId ORDER BY cm.created_at ASC"
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Student Chat - Admin</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="chat-layout">
            <div class="card chat-sidebar">
                <h2>Student conversations</h2>
                <?php while ($t = $threads->fetch_assoc()): ?>
                    <a href="admin_messages.php?student_id=<?= (int) $t['id'] ?>" class="chat-thread-link <?= $studentId === (int) $t['id'] ? 'active' : '' ?>">
                        <strong><?= htmlspecialchars($t['name']) ?></strong>
                        <?php if ($t['unread']): ?><span class="badge badge--danger"><?= (int) $t['unread'] ?> new</span><?php endif; ?>
                        <span class="form-hint"><?= htmlspecialchars(truncate_text($t['last_msg'] ?? '', 40)) ?></span>
                    </a>
                <?php endwhile; ?>
                <p style="margin-top:12px;"><a href="student_profile.php">Browse all students →</a></p>
            </div>
            <div class="card chat-main">
                <?php if ($studentId <= 0 || empty($stu)): ?>
                    <p class="empty-cell">Select a student to chat, or open from <a href="student_profile.php">Student profiles</a>.</p>
                <?php else: ?>
                    <h2><?= htmlspecialchars($stu['name']) ?></h2>
                    <p class="form-hint"><?= htmlspecialchars($stu['email']) ?> · <a href="student_profile.php?id=<?= $studentId ?>">View profile</a></p>
                    <div class="chat-box" id="chatBox">
                        <?php while ($m = $msgs->fetch_assoc()): ?>
                            <?php $mine = (int) $m['sender_user_id'] === $staffId; ?>
                            <div class="chat-bubble <?= $mine ? 'chat-bubble--staff' : 'chat-bubble--mine' ?>">
                                <strong><?= htmlspecialchars($m['sender_name']) ?></strong>
                                <p><?= nl2br(htmlspecialchars($m['body'])) ?></p>
                                <span class="chat-time"><?= date('M d, g:i A', strtotime($m['created_at'])) ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <form method="POST" class="chat-form">
                        <textarea name="body" rows="2" placeholder="Reply to student…" required></textarea>
                        <button type="submit" class="btn btn-primary">Send</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>document.getElementById('chatBox')?.scrollTo(0, 99999);</script>
</body>
</html>
