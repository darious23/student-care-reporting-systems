<?php
session_start();
include "db.php";
include "includes/helpers.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['user']['role'] === 'admin') {
    header("Location: admin_dash.php");
    exit();
}

$msg = '';
if (!empty($_GET['success'])) {
    $msg = 'Your concern was submitted successfully. Our student care team will review it soon.';
    if (!empty($_GET['photos'])) {
        $msg .= ' ' . (int) $_GET['photos'] . ' photo(s) attached as proof.';
    }
}
$uploadWarnings = $_SESSION['upload_warnings'] ?? [];
unset($_SESSION['upload_warnings']);
$error = '';

if ($_POST) {
    $uid = (int) $_SESSION['user']['id'];
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? 'Other');
    $desc = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

    if ($title === '' || $desc === '') {
        $error = 'Please provide a title and description for your concern.';
    } elseif (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
        $priority = 'Medium';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO concerns (user_id, title, type, description, priority, is_anonymous, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $stmt->bind_param("issssi", $uid, $title, $type, $desc, $priority, $anonymous);
        if ($stmt->execute()) {
            $concernId = (int) $conn->insert_id;
            require_once __DIR__ . '/includes/in_app_notify.php';
            notify_staff_new_concern($conn, $concernId, $title, $priority, false);
            $uploadResult = save_concern_attachments($conn, $concernId, $_FILES['proof_images'] ?? []);
            if (!empty($uploadResult['errors'])) {
                $_SESSION['upload_warnings'] = $uploadResult['errors'];
            }
            $redirect = 'submit_concern.php?success=1';
            if ($uploadResult['saved'] > 0) {
                $redirect .= '&photos=' . (int) $uploadResult['saved'];
            }
            header('Location: ' . $redirect);
            exit();
        } else {
            $error = 'Could not save your report. Please run install.php if this is a new setup.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Submit Concern - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner">
            <h2>Speak Up Safely</h2>
            <p>Reporting a concern is a brave step. For serious issues—faculty who wronged you, dirty rooms, or unfair treatment—use <a href="formal_complaint_process.php" style="color:#fff;text-decoration:underline;">Formal Complaints</a> for a tracked process with a written response.</p>
        </div>

        <div class="card form-narrow">
            <h2>Submit a Concern or Complaint</h2>

            <?php if ($msg): ?>
                <p class="alert alert-success"><?= htmlspecialchars($msg) ?></p>
                <?php if ($uploadWarnings): ?>
                    <div class="alert alert-error">
                        <strong>Some photos were not saved:</strong>
                        <ul style="margin:8px 0 0;padding-left:18px;">
                            <?php foreach ($uploadWarnings as $w): ?>
                                <li><?= htmlspecialchars($w) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <a href="student_dash.php" class="btn btn-primary">View My Reports</a>
            <?php else: ?>
                <?php if ($error): ?>
                    <p class="alert alert-error"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <form method="POST" class="form-stack" enctype="multipart/form-data">
                    <label>Short title</label>
                    <input type="text" name="title" placeholder="e.g. Issue in the library" maxlength="150" required>

                    <label>Type of concern</label>
                    <select name="type" required>
                        <option value="Bullying / Peer Conflict">Bullying / Peer Conflict</option>
                        <option value="Harassment / Discrimination">Harassment / Discrimination</option>
                        <option value="Mental Health & Well-being">Mental Health & Well-being</option>
                        <option value="Academic Concern">Academic Concern</option>
                        <option value="Facility / Campus Issue">Facility / Campus Issue</option>
                        <option value="Safety Concern">Safety Concern</option>
                        <option value="Teacher / Staff Concern">Teacher / Staff Concern</option>
                        <option value="Other">Other</option>
                    </select>

                    <label>Urgency</label>
                    <select name="priority">
                        <option value="Low">Low — can wait a few days</option>
                        <option value="Medium" selected>Medium — should be addressed soon</option>
                        <option value="High">High — needs immediate attention</option>
                    </select>

                    <label>Tell us what happened</label>
                    <textarea name="description" rows="6" placeholder="Share what happened, when, where, and who was involved (if you feel comfortable). The more detail you give, the better we can help." required></textarea>
                    <p class="form-hint">Your report is confidential. Only authorized student care staff can read it.</p>

                    <?php require __DIR__ . '/includes/evidence_upload_field.php'; ?>

                    <div class="checkbox-row">
                        <input type="checkbox" name="is_anonymous" id="anon" value="1">
                        <label for="anon">
                            <strong>Submit anonymously</strong><br>
                            Your name will be hidden from admins when they view the report list. Your account is still linked so you can track updates on your dashboard.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:20px;">Submit Report</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
