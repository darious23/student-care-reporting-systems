<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/formal_complaint.php";

require_once "includes/auth.php";
require_staff();

$id = (int) ($_GET['id'] ?? 0);
$msg = '';
$error = '';

$stmt = $conn->prepare(
    "SELECT concerns.*, users.name, users.email
     FROM concerns
     JOIN users ON concerns.user_id = users.id
     WHERE concerns.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();

if (!$report) {
    header("Location: manage_reports.php");
    exit();
}

$isFormal = is_formal_complaint($report);
$categories = formal_complaint_categories();

if ($_POST) {
    $status = $_POST['status'] ?? 'Pending';
    $response = trim($_POST['admin_response'] ?? '');
    $allowed = ['Pending', 'In Progress', 'Resolved'];
    if (!in_array($status, $allowed, true)) {
        $status = 'Pending';
    }

    if ($isFormal) {
        $stage = $_POST['ferpa_stage'] ?? 'Submitted';
        if (!in_array($stage, formal_stage_keys(), true)) {
            $stage = $report['ferpa_stage'] ?? 'Submitted';
        }
        $status = formal_status_for_stage($stage);
        $stmtUp = $conn->prepare(
            "UPDATE concerns SET status = ?, admin_response = ?, ferpa_stage = ? WHERE id = ?"
        );
        $stmtUp->bind_param("sssi", $status, $response, $stage, $id);
    } else {
        $stmtUp = $conn->prepare("UPDATE concerns SET status = ?, admin_response = ? WHERE id = ?");
        $stmtUp->bind_param("ssi", $status, $response, $id);
    }

    if ($stmtUp->execute()) {
        header('Location: report_detail.php?id=' . $id . '&msg=updated');
        exit();
    }
    $error = 'Could not update the report.';
}

if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $msg = 'Report updated successfully.';
}

$studentLabel = !empty($report['is_anonymous'])
    ? 'Anonymous Student (identity hidden)'
    : htmlspecialchars($report['name']) . ' (' . htmlspecialchars($report['email']) . ')';

$currentStage = $report['ferpa_stage'] ?? 'Submitted';
$stages = formal_process_stages();
$attachments = get_concern_attachments($conn, $id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Report #<?= $id ?> - Admin</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <a href="manage_reports.php" class="btn btn-secondary btn-sm" style="margin-bottom:16px;">&larr; All Reports</a>

            <?php if ($msg): ?><p class="alert alert-success"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
            <?php if ($error): ?><p class="alert alert-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

            <?php if ($isFormal): ?>
                <span class="badge badge--formal">📋 Formal Complaint</span>
            <?php endif; ?>

            <h1><?= htmlspecialchars($report['title'] ?? 'Concern Report') ?></h1>
            <p style="color:#64748b;margin-top:0;">Report #<?= (int) $report['id'] ?> &middot; <?= $studentLabel ?></p>

            <div class="report-meta">
                <div><span>Type</span><strong><?= htmlspecialchars($report['type']) ?></strong></div>
                <?php if ($isFormal && !empty($report['alleged_violation'])): ?>
                    <div><span>Complaint about</span><strong><?= htmlspecialchars($categories[$report['alleged_violation']] ?? $report['alleged_violation']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($report['incident_date'])): ?>
                    <div><span>Incident date</span><strong><?= date('M d, Y', strtotime($report['incident_date'])) ?></strong></div>
                <?php endif; ?>
                <div><span>Priority</span><strong><span class="badge <?= priority_badge_class($report['priority'] ?? 'Medium') ?>"><?= htmlspecialchars($report['priority'] ?? 'Medium') ?></span></strong></div>
                <div><span>Status</span><strong><span class="badge <?= status_badge_class($report['status']) ?>"><?= htmlspecialchars($report['status']) ?></span></strong></div>
                <?php if ($isFormal): ?>
                    <div><span>Process stage</span><strong><?= htmlspecialchars($stages[$currentStage]['label'] ?? $currentStage) ?></strong></div>
                <?php endif; ?>
                <div><span>Submitted</span><strong><?= date('M d, Y g:i A', strtotime($report['created_at'])) ?></strong></div>
            </div>

            <?php if ($isFormal && (!empty($report['records_involved']) || !empty($report['desired_remedy']))): ?>
                <div class="formal-detail-box">
                    <?php if (!empty($report['records_involved'])): ?>
                        <h4>Location / room</h4>
                        <p><?= nl2br(htmlspecialchars($report['records_involved'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($report['desired_remedy'])): ?>
                        <h4>Desired outcome</h4>
                        <p><?= nl2br(htmlspecialchars($report['desired_remedy'])) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h3>Student statement</h3>
            <p style="line-height:1.7;white-space:pre-wrap;"><?= htmlspecialchars($report['description']) ?></p>

            <?= render_concern_attachments($attachments) ?>

            <?php if ($isFormal): ?>
                <hr style="border:none;border-top:1px solid #e2e8f0;margin:28px 0;">
                <h3>Complaint process tracker</h3>
                <p class="form-hint">Advance through each step. The student sees this timeline on their report page.</p>
                <?= render_formal_timeline($currentStage) ?>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid #e2e8f0;margin:28px 0;">

            <h3>Update case</h3>
            <form method="POST" class="form-stack" style="max-width:640px;">
                <?php if ($isFormal): ?>
                    <label>Complaint process stage</label>
                    <select name="ferpa_stage">
                        <?php foreach ($stages as $key => $info): ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $currentStage === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($info['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">Status updates automatically based on the stage.</p>
                <?php else: ?>
                    <label>Status</label>
                    <select name="status">
                        <option value="Pending" <?= $report['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="In Progress" <?= $report['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="Resolved" <?= $report['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>
                <?php endif; ?>

                <label>Official response to student</label>
                <textarea name="admin_response" rows="6" placeholder="<?= $isFormal ? 'Acknowledgment, investigation update, or final decision the student will read…' : 'Write a clear response the student will see on their dashboard.' ?>"><?= htmlspecialchars($report['admin_response'] ?? '') ?></textarea>

                <button type="submit" class="btn btn-primary">Save Update</button>
            </form>
        </div>
    </div>
</body>
</html>
