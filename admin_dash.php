<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_once "includes/analytics.php";
require_staff();

$summary = analytics_summary_counts($conn);
$byStatus = analytics_concerns_by_status($conn);
$byType = analytics_concerns_by_type($conn);
$monthly = analytics_monthly_concerns($conn);

$res = $conn->query(
    "SELECT concerns.*, users.name FROM concerns
     JOIN users ON concerns.user_id = users.id
     ORDER BY id DESC LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <title>Case Management - Student Care</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Case Management Dashboard</h1>
            <p style="color:#64748b;">Analytics, active cases, and quick actions for guidance staff.</p>
        </div>

        <?php if ($summary['new_emergencies'] > 0): ?>
            <div class="alert-banner--emergency">
                <strong>New emergency alert<?= $summary['new_emergencies'] > 1 ? 's' : '' ?>.</strong>
                <a href="manage_emergencies.php">Open emergency inbox</a>
                · <a href="notification_center.php">Notifications</a>
            </div>
        <?php endif; ?>

        <div class="stats-grid stats-grid--compact">
            <div class="stat-card"><div class="num"><?= $summary['students'] ?></div><div class="label">Students</div></div>
            <div class="stat-card pending"><div class="num"><?= $summary['open_concerns'] ?></div><div class="label">Open cases</div></div>
            <div class="stat-card progress"><div class="num"><?= $summary['pending_appointments'] ?></div><div class="label">Pending appointments</div></div>
            <div class="stat-card" style="border-left-color:#ef4444;"><div class="num"><?= $summary['new_emergencies'] ?></div><div class="label">New emergencies</div></div>
            <div class="stat-card"><div class="num"><?= $summary['high_risk_mood'] ?></div><div class="label">High-risk mood (7d)</div></div>
            <div class="stat-card"><div class="num"><?= $summary['unread_chats'] ?></div><div class="label">Unread chats</div></div>
        </div>

        <div class="charts-grid">
            <div class="card"><h2>Reports by status</h2><canvas id="chartStatus" height="200"></canvas></div>
            <div class="card"><h2>Reports by type</h2><canvas id="chartType" height="200"></canvas></div>
            <div class="card chart-wide"><h2>Reports per month</h2><canvas id="chartMonthly" height="120"></canvas></div>
        </div>

        <div class="quick-actions-grid">
            <a href="manage_emergencies.php" class="quick-action quick-action--danger">Emergency alerts</a>
            <a href="admin_messages.php" class="quick-action">Student chat</a>
            <a href="manage_appointments.php" class="quick-action">Appointments</a>
            <a href="manage_reports.php" class="quick-action">All reports</a>
            <a href="student_profile.php" class="quick-action">Student profiles</a>
            <a href="manage_surveys.php" class="quick-action">Guidance surveys</a>
            <a href="export_reports.php" class="quick-action">Export PDF</a>
        </div>

        <div class="card">
            <h2>Recent cases</h2>
            <div class="table-wrap">
                <table>
                    <tr><th>Student</th><th>Title</th><th>Type</th><th>Status</th><th></th></tr>
                    <?php while ($row = $res->fetch_assoc()): ?>
                        <tr>
                            <td><?= !empty($row['is_anonymous']) ? 'Anonymous' : htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['title'] ?? 'Report') ?></td>
                            <td><?= htmlspecialchars($row['type']) ?></td>
                            <td><span class="badge <?= status_badge_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            <td><a href="report_detail.php?id=<?= (int)$row['id'] ?>" class="btn btn-secondary btn-sm">Open</a></td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>
    <script>
    const statusData = <?= json_encode(array_values($byStatus)) ?>;
    const statusLabels = <?= json_encode(array_keys($byStatus)) ?>;
    const typeData = <?= json_encode(array_values($byType)) ?>;
    const typeLabels = <?= json_encode(array_keys($byType)) ?>;
    const monthData = <?= json_encode($monthly['values']) ?>;
    const monthLabels = <?= json_encode($monthly['labels']) ?>;

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: ['#f59e0b','#3b82f6','#22c55e'] }] }
    });
    new Chart(document.getElementById('chartType'), {
        type: 'bar',
        data: { labels: typeLabels, datasets: [{ label: 'Reports', data: typeData, backgroundColor: '#6366f1' }] },
        options: { scales: { x: { ticks: { maxRotation: 45, minRotation: 45 } } } }
    });
    new Chart(document.getElementById('chartMonthly'), {
        type: 'line',
        data: { labels: monthLabels, datasets: [{ label: 'Reports', data: monthData, borderColor: '#2563eb', fill: true, backgroundColor: 'rgba(37,99,235,0.1)' }] }
    });
    </script>
</body>
</html>
