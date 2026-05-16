<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_once "includes/schema_extended.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$categories = feedback_categories();
$sent = !empty($_GET['sent']);

if ($_POST) {
    $cat = $_POST['category'] ?? '';
    $rating = (int) ($_POST['rating'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $anon = isset($_POST['is_anonymous']) ? 1 : 0;

    if (!in_array($cat, $categories, true) || $message === '') {
        $error = 'Choose a category and enter your feedback.';
    } else {
        $ratingVal = ($rating >= 1 && $rating <= 5) ? $rating : null;
        $userId = $anon ? null : $uid;
        $stmt = $conn->prepare(
            "INSERT INTO feedback (user_id, category, rating, message, is_anonymous) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('isisi', $userId, $cat, $ratingVal, $message, $anon);
        $stmt->execute();
        header('Location: feedback.php?sent=1');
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
    <title>Feedback & Suggestions</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Feedback & Suggestions</h1>
            <p class="page-subtitle">Rate school services, suggest improvements—cafeteria, facilities, teachers—anonymously if you prefer.</p>
        </div>
        <?php if ($sent): ?>
            <p class="alert alert-success">Thank you! Your feedback helps improve our campus.</p>
        <?php else: ?>
            <div class="card form-narrow">
                <form method="POST" class="form-stack">
                    <label>Category</label>
                    <select name="category" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Rating (optional)</label>
                    <select name="rating">
                        <option value="0">— No rating —</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>"><?= $i ?> stars</option>
                        <?php endfor; ?>
                    </select>
                    <label>Your feedback</label>
                    <textarea name="message" rows="5" required placeholder="What should the school improve?"></textarea>
                    <div class="checkbox-row">
                        <input type="checkbox" name="is_anonymous" id="fa" value="1">
                        <label for="fa"><strong>Submit anonymously</strong></label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Submit feedback</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
