<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_student();

$uid = (int) $_SESSION['user']['id'];

$open = $conn->query(
    "SELECT s.* FROM guidance_surveys s
     WHERE s.is_open = 1
     AND NOT EXISTS (
         SELECT 1 FROM guidance_survey_responses r WHERE r.survey_id = s.id AND r.user_id = " . $uid . "
     )
     ORDER BY s.created_at DESC"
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
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Guidance surveys</h1>
            <p class="page-subtitle">Your counselor may send school-wide questions here. Complete any open survey below.</p>
        </div>
        <?php if ($open->num_rows === 0): ?>
            <div class="card">
                <p>You have no open surveys right now. Check back when guidance sends a new one.</p>
                <a href="survey.php" class="btn btn-secondary">Daily wellness survey</a>
            </div>
        <?php else: ?>
            <?php while ($s = $open->fetch_assoc()): ?>
                <div class="card survey-card-open">
                    <h2><?= htmlspecialchars($s['title']) ?></h2>
                    <p class="form-hint">Posted <?= date('M d, Y', strtotime($s['created_at'])) ?></p>
                    <p><?= nl2br(htmlspecialchars($s['question_text'])) ?></p>
                    <a href="take_guidance_survey.php?id=<?= (int) $s['id'] ?>" class="btn btn-primary">Respond</a>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</body>
</html>
