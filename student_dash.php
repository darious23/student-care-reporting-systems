<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/formal_complaint.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
if (in_array($_SESSION['user']['role'], ['admin', 'guidance'], true)) {
    header("Location: admin_dash.php");
    exit();
}

$user = $_SESSION['user'];
$uid = (int) $user['id'];

$stats = ['pending' => 0, 'progress' => 0, 'resolved' => 0];
$statRes = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM concerns WHERE user_id = ? GROUP BY status");
$statRes->bind_param("i", $uid);
$statRes->execute();
$statRows = $statRes->get_result();
while ($row = $statRows->fetch_assoc()) {
    if ($row['status'] === 'In Progress') {
        $stats['progress'] = (int) $row['cnt'];
    } elseif ($row['status'] === 'Resolved') {
        $stats['resolved'] = (int) $row['cnt'];
    } else {
        $stats['pending'] += (int) $row['cnt'];
    }
}

$reportsStmt = $conn->prepare("SELECT * FROM concerns WHERE user_id = ? ORDER BY id DESC");
$reportsStmt->bind_param("i", $uid);
$reportsStmt->execute();
$reportList = $reportsStmt->get_result();
$myReports = [];
while ($r = $reportList->fetch_assoc()) {
    $myReports[] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Dashboard - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner">
            <h2>Welcome, <?= htmlspecialchars($user['name']) ?></h2>
            <p>You are not alone. If something is affecting your studies or well-being, filing a concern here is private, respected, and taken seriously by our care team.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="num"><?= $stats['pending'] ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card progress">
                <div class="num"><?= $stats['progress'] ?></div>
                <div class="label">In Progress</div>
            </div>
            <div class="stat-card resolved">
                <div class="num"><?= $stats['resolved'] ?></div>
                <div class="label">Resolved</div>
            </div>
        </div>

        <div class="quick-actions-grid">
            <a href="emergency_alert.php" class="quick-action quick-action--danger">Emergency alert</a>
            <a href="submit_concern.php" class="quick-action">Submit concern</a>
            <a href="counseling.php" class="quick-action">Book counseling</a>
            <a href="messages.php" class="quick-action">Chat guidance</a>
            <a href="survey.php" class="quick-action">Wellness survey</a>
            <a href="student_surveys.php" class="quick-action">Guidance surveys</a>
            <a href="feedback.php" class="quick-action">Give feedback</a>
        </div>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <h2 style="margin:0;">My Reports</h2>
                <a href="submit_concern.php" class="btn btn-primary">+ New Concern</a>
            </div>

            <?php if (count($myReports) === 0): ?>
                <div class="empty-state empty-state--cards">
                    <span class="empty-icon">📝</span>
                    <p>You have not submitted any concerns yet.</p>
                    <a href="submit_concern.php" class="btn btn-primary">Submit Your First Report</a>
                </div>
            <?php else: ?>
                <div class="report-cards-grid">
                    <?php foreach ($myReports as $row): ?>
                        <?php
                        $id = (int) $row['id'];
                        $priority = $row['priority'] ?? 'Medium';
                        $hasResponse = !empty(trim($row['admin_response'] ?? ''));
                        $rowFormal = is_formal_complaint($row);
                        ?>
                        <article class="report-card report-card--student <?= report_priority_card_class($priority) ?> <?= $rowFormal ? 'report-card--formal' : '' ?>">
                            <div class="report-card__accent"></div>
                            <header class="report-card__header">
                                <span class="report-card__icon"><?= concern_type_icon($row['type']) ?></span>
                                <div class="report-card__titles">
                                    <h3 class="report-card__title">
                                        <a href="view_report.php?id=<?= $id ?>"><?= htmlspecialchars($row['title'] ?? 'Concern Report') ?></a>
                                    </h3>
                                    <p class="report-card__id"><?= date('M d, Y', strtotime($row['created_at'])) ?></p>
                                </div>
                            </header>
                            <?php if (!empty($row['is_anonymous'])): ?>
                                <span class="anon-tag" style="margin-bottom:8px;display:inline-block;">Submitted anonymously</span>
                            <?php endif; ?>
                            <p class="report-card__type"><?= htmlspecialchars($row['type']) ?></p>
                            <p class="report-card__excerpt"><?= truncate_text($row['description'], 100) ?></p>
                            <div class="report-card__badges">
                                <?php if ($rowFormal): ?>
                                    <span class="badge badge--formal">Formal</span>
                                <?php endif; ?>
                                <span class="badge <?= priority_badge_class($priority) ?>"><?= htmlspecialchars($priority) ?></span>
                                <span class="badge <?= status_badge_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span>
                                <?php if ($hasResponse): ?>
                                    <span class="badge badge--replied">New reply</span>
                                <?php endif; ?>
                            </div>
                            <footer class="report-card__footer">
                                <a href="view_report.php?id=<?= $id ?>" class="btn btn-primary btn-sm btn-block">View details</a>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
