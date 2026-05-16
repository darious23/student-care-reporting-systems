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

$id = (int) ($_GET['id'] ?? 0);
$uid = (int) $_SESSION['user']['id'];

$stmt = $conn->prepare("SELECT * FROM concerns WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();

if (!$report) {
    header("Location: student_dash.php");
    exit();
}

$isFormal = is_formal_complaint($report);
$stage = $report['ferpa_stage'] ?? 'Submitted';
$categories = formal_complaint_categories();
$attachments = get_concern_attachments($conn, $id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title><?= $isFormal ? 'Formal Complaint' : 'Report' ?> - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card">
            <a href="student_dash.php" class="btn btn-secondary btn-sm" style="margin-bottom:16px;">&larr; Back to Dashboard</a>

            <?php if ($isFormal): ?>
                <span class="badge badge--formal">📋 Formal Complaint</span>
            <?php endif; ?>

            <h1><?= htmlspecialchars($report['title'] ?? 'Concern Report') ?></h1>
            <?php if (!empty($report['is_anonymous'])): ?>
                <span class="anon-tag">Submitted anonymously</span>
            <?php endif; ?>

            <div class="report-meta">
                <div><span>Type</span><strong><?= htmlspecialchars($report['type']) ?></strong></div>
                <?php if ($isFormal && !empty($report['alleged_violation'])): ?>
                    <div><span>About</span><strong><?= htmlspecialchars($categories[$report['alleged_violation']] ?? $report['alleged_violation']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($report['incident_date'])): ?>
                    <div><span>Incident date</span><strong><?= date('M d, Y', strtotime($report['incident_date'])) ?></strong></div>
                <?php endif; ?>
                <div><span>Priority</span><strong><span class="badge <?= priority_badge_class($report['priority'] ?? 'Medium') ?>"><?= htmlspecialchars($report['priority'] ?? 'Medium') ?></span></strong></div>
                <div><span>Status</span><strong><span class="badge <?= status_badge_class($report['status']) ?>"><?= htmlspecialchars($report['status']) ?></span></strong></div>
                <div><span>Submitted</span><strong><?= date('M d, Y g:i A', strtotime($report['created_at'])) ?></strong></div>
            </div>

            <?php if ($isFormal): ?>
                <h3 style="margin-top:28px;">Your complaint progress</h3>
                <p class="form-hint">Follow where your formal complaint is in the process—from submission to investigation to the school's response.</p>
                <?= render_formal_timeline($stage) ?>
            <?php endif; ?>

            <h3>Your statement</h3>
            <p style="line-height:1.7;white-space:pre-wrap;"><?= htmlspecialchars($report['description']) ?></p>

            <?= render_concern_attachments($attachments) ?>

            <?php if (!empty($report['updated_at']) && $report['updated_at'] !== $report['created_at']): ?>
                <p class="form-hint">Last updated: <?= date('M d, Y g:i A', strtotime($report['updated_at'])) ?></p>
            <?php endif; ?>

            <?php if (!empty($report['admin_response'])): ?>
                <div class="response-box <?= $isFormal ? 'response-box--formal' : '' ?>">
                    <h3><?= $isFormal ? 'Official response from Student Care' : 'Response from Student Care Office' ?></h3>
                    <p style="line-height:1.7;white-space:pre-wrap;margin:0;"><?= htmlspecialchars($report['admin_response']) ?></p>
                </div>
            <?php else: ?>
                <p class="alert alert-info" style="margin-top:24px;">
                    <?= $isFormal
                        ? 'Your formal complaint is in the process. You should receive acknowledgment within about 5 business days.'
                        : 'Your report is being reviewed. You will see a response here when staff updates your case.' ?>
                </p>
            <?php endif; ?>

            <?php if ($isFormal && in_array($stage, ['Finding Issued', 'Closed'], true)): ?>
                <p class="form-hint" style="margin-top:16px;">
                    Disagree with the outcome? Check your written response for appeal instructions, or ask Student Care to escalate to a Dean or Facilities Office.
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
