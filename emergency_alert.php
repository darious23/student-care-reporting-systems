<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_once "includes/schema_extended.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$types = emergency_alert_types();
$sent = !empty($_GET['sent']);

if ($_POST) {
    $type = $_POST['alert_type'] ?? '';
    $location = trim($_POST['location_info'] ?? '');
    $classroom = trim($_POST['classroom'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if (!in_array($type, $types, true)) {
        $error = 'Select an alert type.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO emergency_alerts (user_id, alert_type, location_info, classroom, description, status)
             VALUES (?, ?, ?, ?, ?, 'New')"
        );
        $stmt->bind_param('issss', $uid, $type, $location, $classroom, $desc);
        $stmt->execute();
        $newId = (int) $conn->insert_id;
        require_once __DIR__ . '/includes/in_app_notify.php';
        notify_staff_new_emergency($conn, $newId, $_SESSION['user']['name'] ?? 'A student', $type);
        header('Location: emergency_alert.php?sent=1');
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
    <title>Emergency Alert</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner hero-banner--danger">
            <h2>🚨 Emergency / Safety Alert</h2>
            <p>One-click alert to notify admins immediately. For life-threatening danger, call campus security or 911 first.</p>
        </div>

        <?php if ($sent): ?>
            <div class="card">
                <p class="alert alert-success"><strong>Alert sent.</strong> Student Care staff have been notified in their dashboard.</p>
                <a href="student_dash.php" class="btn btn-primary">Back to dashboard</a>
            </div>
        <?php else: ?>
            <div class="card form-narrow">
                <form method="POST" class="form-stack">
                    <label>What is happening?</label>
                    <div class="alert-type-grid">
                        <?php foreach ($types as $t): ?>
                            <label class="alert-type-btn">
                                <input type="radio" name="alert_type" value="<?= htmlspecialchars($t) ?>" required>
                                <span><?= htmlspecialchars($t) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label>Location / building</label>
                    <input type="text" name="location_info" placeholder="e.g. Main building, 2nd floor hallway">
                    <label>Classroom or room number</label>
                    <input type="text" name="classroom" placeholder="e.g. Room 204">
                    <label>Details (optional)</label>
                    <textarea name="description" rows="3" placeholder="What is happening right now?"></textarea>
                    <button type="submit" class="btn btn-danger btn-block btn-lg">Send immediate alert</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
