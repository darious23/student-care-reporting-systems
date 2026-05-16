<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$sid = (int) ($_GET['id'] ?? 0);
$err = '';

$stmt = $conn->prepare("SELECT * FROM guidance_surveys WHERE id = ? AND is_open = 1");
$stmt->bind_param('i', $sid);
$stmt->execute();
$survey = $stmt->get_result()->fetch_assoc();

if (!$survey) {
    header('Location: student_surveys.php');
    exit();
}

$done = $conn->prepare("SELECT id FROM guidance_survey_responses WHERE survey_id = ? AND user_id = ?");
$done->bind_param('ii', $sid, $uid);
$done->execute();
if ($done->get_result()->num_rows > 0) {
    header('Location: student_surveys.php');
    exit();
}

if ($_POST) {
    $text = trim($_POST['response_text'] ?? '');
    if ($text === '') {
        $err = 'Please enter your answer.';
    } else {
        $ins = $conn->prepare("INSERT INTO guidance_survey_responses (survey_id, user_id, response_text) VALUES (?,?,?)");
        $ins->bind_param('iis', $sid, $uid, $text);
        $ins->execute();
        header('Location: student_surveys.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title><?= htmlspecialchars($survey['title']) ?></title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card form-narrow">
            <h1><?= htmlspecialchars($survey['title']) ?></h1>
            <p><?= nl2br(htmlspecialchars($survey['question_text'])) ?></p>
            <?php if ($err): ?><p class="alert alert-error"><?= htmlspecialchars($err) ?></p><?php endif; ?>
            <form method="POST" class="form-stack">
                <label>Your response</label>
                <textarea name="response_text" rows="6" required placeholder="Share your answer…"></textarea>
                <button type="submit" class="btn btn-primary btn-block">Submit</button>
            </form>
            <p style="margin-top:16px;"><a href="student_surveys.php" class="btn btn-secondary">Back</a></p>
        </div>
    </div>
</body>
</html>
