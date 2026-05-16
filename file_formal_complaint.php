<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/formal_complaint.php";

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
    $msg = 'Your formal complaint was submitted. Student Care will acknowledge it within about 5 business days. Track progress on your dashboard.';
    if (!empty($_GET['photos'])) {
        $msg .= ' ' . (int) $_GET['photos'] . ' photo(s) attached as proof.';
    }
}
$uploadWarnings = $_SESSION['upload_warnings'] ?? [];
unset($_SESSION['upload_warnings']);
$error = '';
$categories = formal_complaint_categories();

if ($_POST) {
    $uid = (int) $_SESSION['user']['id'];
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['complaint_category'] ?? '');
    $incidentDate = trim($_POST['incident_date'] ?? '');
    $location = trim($_POST['location_details'] ?? '');
    $outcome = trim($_POST['desired_outcome'] ?? '');
    $facultyOrRoom = trim($_POST['involved_parties'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

    if ($title === '' || $desc === '' || $category === '') {
        $error = 'Please complete the title, complaint type, and detailed statement.';
    } elseif (!array_key_exists($category, $categories)) {
        $error = 'Please select a valid complaint type.';
    } else {
        $type = FORMAL_COMPLAINT_TYPE;
        $priority = 'High';
        $stage = 'Submitted';
        $status = formal_status_for_stage($stage);
        $incidentSql = ($incidentDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $incidentDate)) ? $incidentDate : null;

        $fullDesc = "Complaint type: " . $categories[$category] . "\n\n";
        if ($facultyOrRoom !== '') {
            $fullDesc .= "Faculty / room / people involved:\n" . $facultyOrRoom . "\n\n";
        }
        if ($location !== '') {
            $fullDesc .= "Location (room, building, floor):\n" . $location . "\n\n";
        }
        if ($outcome !== '') {
            $fullDesc .= "What you want to happen:\n" . $outcome . "\n\n";
        }
        $fullDesc .= "Detailed statement:\n" . $desc;

        $stmt = $conn->prepare(
            "INSERT INTO concerns (
                user_id, title, type, description, priority, is_anonymous, is_ferpa,
                ferpa_stage, incident_date, alleged_violation, records_involved, desired_remedy, status
            ) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "isssisssssss",
            $uid,
            $title,
            $type,
            $fullDesc,
            $priority,
            $anonymous,
            $stage,
            $incidentSql,
            $category,
            $location,
            $outcome,
            $status
        );

        if ($stmt->execute()) {
            $concernId = (int) $conn->insert_id;
            require_once __DIR__ . '/includes/in_app_notify.php';
            notify_staff_new_concern($conn, $concernId, $title, $priority, true);
            $uploadResult = save_concern_attachments($conn, $concernId, $_FILES['proof_images'] ?? []);
            if (!empty($uploadResult['errors'])) {
                $_SESSION['upload_warnings'] = $uploadResult['errors'];
            }
            $redirect = 'file_formal_complaint.php?success=1';
            if ($uploadResult['saved'] > 0) {
                $redirect .= '&photos=' . (int) $uploadResult['saved'];
            }
            header('Location: ' . $redirect);
            exit();
        }
        $error = 'Could not save your complaint. Please run install.php once to update the database.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>File Formal Complaint - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner hero-banner--formal">
            <h2>File a Formal Complaint</h2>
            <p>Use this for serious issues: faculty who wronged you, dirty rooms, unfair treatment. Be specific about <strong>who</strong>, <strong>where</strong>, and <strong>when</strong>.</p>
        </div>

        <div class="card form-narrow">
            <p><a href="formal_complaint_process.php" class="btn btn-secondary btn-sm">&larr; Back to complaint process</a></p>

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
                <a href="student_dash.php" class="btn btn-primary">View my reports</a>
            <?php else: ?>
                <?php if ($error): ?>
                    <p class="alert alert-error"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <div class="alert alert-info">
                    <strong>Formal vs quick report:</strong> A quick concern on “Submit Concern” is fine for general issues. Use this form when you need acknowledgment, investigation, and a written response.
                </div>

                <form method="POST" class="form-stack" enctype="multipart/form-data">
                    <label>Complaint title <span class="required">*</span></label>
                    <input type="text" name="title" placeholder="e.g. Professor Smith was unfair during midterms" maxlength="150" required>

                    <label>What is this about? <span class="required">*</span></label>
                    <select name="complaint_category" required>
                        <option value="">— Select type —</option>
                        <?php foreach ($categories as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($key) ?> — <?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Faculty name, staff, or room involved</label>
                    <input type="text" name="involved_parties" placeholder="e.g. Prof. Cruz, Room 204, Janitor on 2nd floor">

                    <label>Location (building, room, floor)</label>
                    <textarea name="location_details" rows="2" placeholder="e.g. Science Building, Lab 3B — trash not emptied, floors dirty"></textarea>

                    <label>Date of incident (if known)</label>
                    <input type="date" name="incident_date">

                    <label>What should happen? (desired outcome)</label>
                    <textarea name="desired_outcome" rows="3" placeholder="e.g. Room cleaned daily, meeting with department head, apology, grade review…"></textarea>

                    <label>Full details <span class="required">*</span></label>
                    <textarea name="description" rows="6" placeholder="Describe what happened, who was there, and how it affected you. The more detail, the better we can investigate." required></textarea>

                    <?php require __DIR__ . '/includes/evidence_upload_field.php'; ?>

                    <div class="checkbox-row checkbox-row--formal">
                        <input type="checkbox" name="is_anonymous" id="anon" value="1">
                        <label for="anon">
                            <strong>Hide my name in admin lists</strong><br>
                            Your account stays linked so you can track updates. Investigations may still need to verify your identity privately.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:20px;">Submit formal complaint</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
