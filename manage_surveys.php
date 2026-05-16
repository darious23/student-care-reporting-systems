<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_once "includes/in_app_notify.php";
require_staff();

$staffId = (int) $_SESSION['user']['id'];
$msg = $_GET['msg'] ?? '';

if ($_POST) {
    $title = trim($_POST['title'] ?? '');
    $qtext = trim($_POST['question_text'] ?? '');
    if ($title !== '' && $qtext !== '') {
        $stmt = $conn->prepare(
            "INSERT INTO guidance_surveys (title, question_text, created_by, is_open) VALUES (?,?,?,1)"
        );
        $stmt->bind_param('ssi', $title, $qtext, $staffId);
        $stmt->execute();
        $sid = (int) $conn->insert_id;
        notify_students_new_guidance_survey($conn, $sid, $title);
        header('Location: manage_surveys.php?msg=sent');
        exit();
    }
}

$surveys = $conn->query(
    "SELECT s.*, u.name AS author FROM guidance_surveys s
     LEFT JOIN users u ON s.created_by = u.id
     ORDER BY s.created_at DESC LIMIT 30"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Guidance surveys</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Guidance surveys</h1>
            <p class="page-subtitle">Publish a question to <strong>all students</strong> at once. Each student gets an in-app notification and can respond once per survey.</p>
            <?php if ($msg === 'sent'): ?>
                <p class="alert alert-success">Survey published and students were notified.</p>
            <?php endif; ?>
            <form method="POST" class="form-stack" style="max-width:640px;margin-top:16px;">
                <label>Survey title</label>
                <input type="text" name="title" required placeholder="e.g. Midterm wellness check">
                <label>Question for students</label>
                <textarea name="question_text" rows="5" required placeholder="What would you like to ask every student?"></textarea>
                <button type="submit" class="btn btn-primary">Send to all students</button>
            </form>
        </div>

        <?php while ($s = $surveys->fetch_assoc()):
            $sid = (int) $s['id'];
            $cnt = $conn->query("SELECT COUNT(*) AS c FROM guidance_survey_responses WHERE survey_id = " . $sid)->fetch_assoc();
            $c = (int) ($cnt['c'] ?? 0);
            ?>
            <div class="card">
                <h2><?= htmlspecialchars($s['title']) ?></h2>
                <p class="form-hint"><?= date('M d, Y g:i A', strtotime($s['created_at'])) ?>
                    <?php if (!empty($s['author'])): ?> · <?= htmlspecialchars($s['author']) ?><?php endif; ?>
                    · <strong><?= $c ?></strong> response<?= $c === 1 ? '' : 's' ?></p>
                <p><?= nl2br(htmlspecialchars($s['question_text'])) ?></p>
                <h3 style="margin-top:20px;font-size:1rem;">Responses</h3>
                <?php
                $ans = $conn->query(
                    "SELECT r.response_text, r.created_at, u.name FROM guidance_survey_responses r
                     JOIN users u ON r.user_id = u.id WHERE r.survey_id = " . $sid . "
                     ORDER BY r.created_at DESC LIMIT 200"
                );
                if ($ans->num_rows === 0): ?>
                    <p class="form-hint">No responses yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <tr><th>Student</th><th>Answer</th><th>Submitted</th></tr>
                            <?php while ($a = $ans->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($a['name']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($a['response_text'])) ?></td>
                                    <td><?= date('M j, Y g:i A', strtotime($a['created_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
