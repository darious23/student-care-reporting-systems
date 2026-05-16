<?php
session_start();
include 'db.php';
include 'includes/helpers.php';
require_once 'includes/auth.php';
require_staff();
require_once 'includes/in_app_notify.php';

$newEmergencies = $conn->query(
    "SELECT e.id, e.alert_type, e.created_at, e.description, u.name
     FROM emergency_alerts e
     JOIN users u ON e.user_id = u.id
     WHERE e.status = 'New'
     AND e.alert_type IN ('Violence','Harassment','Emergency','Safety Threat')
     ORDER BY e.created_at DESC"
);

$pendingConcerns = $conn->query(
    "SELECT c.id, c.title, c.type, c.priority, c.created_at, c.is_anonymous, u.name
     FROM concerns c
     JOIN users u ON c.user_id = u.id
     WHERE c.status = 'Pending'
     ORDER BY FIELD(c.priority,'High','Medium','Low'), c.id DESC
     LIMIT 50"
);

$emCount = $newEmergencies ? $newEmergencies->num_rows : 0;
$cCount = $pendingConcerns ? $pendingConcerns->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Alerts — Student Care</title>
</head>
<body>
    <?php include 'includes/admin_nav.php'; ?>
    <div class="main">
        <div class="card">
            <h1>🔔 Alerts &amp; pending complaints</h1>
            <p class="page-subtitle">
                New emergency alerts and concern reports still marked <strong>Pending</strong>.
                The bell in the sidebar shows how many need your attention.
            </p>
            <p class="form-hint" style="margin-bottom:0;">
                <a href="notification_center.php">All notifications</a> ·
                <a href="manage_emergencies.php">Emergency Alerts page</a> ·
                <a href="manage_reports.php?status=Pending">Pending reports (filtered)</a>
            </p>
        </div>

        <div class="card">
            <h2>New emergency alerts <span class="attention-section-count"><?= (int) $emCount ?></span></h2>
            <?php if ($emCount === 0): ?>
                <p class="form-hint">No new safety alerts right now.</p>
            <?php else: ?>
                <ul class="attention-list">
                    <?php
                    while ($e = $newEmergencies->fetch_assoc()):
                        $snippet = trim((string) ($e['description'] ?? ''));
                        if (strlen($snippet) > 120) {
                            $snippet = substr($snippet, 0, 117) . '…';
                        }
                    ?>
                        <li class="attention-list__item attention-list__item--emergency">
                            <div>
                                <strong><?= htmlspecialchars($e['alert_type']) ?></strong>
                                <span class="form-hint"> · <?= htmlspecialchars($e['name']) ?> · <?= date('M j, Y g:i A', strtotime($e['created_at'])) ?></span>
                                <?php if ($snippet !== ''): ?>
                                    <p class="attention-list__snippet"><?= htmlspecialchars($snippet) ?></p>
                                <?php endif; ?>
                            </div>
                            <a href="manage_emergencies.php" class="btn btn-primary btn-sm">Open emergencies</a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Pending concerns &amp; complaints <span class="attention-section-count"><?= (int) $cCount ?></span></h2>
            <?php if ($cCount === 0): ?>
                <p class="form-hint">No pending reports.</p>
            <?php else: ?>
                <ul class="attention-list">
                    <?php while ($c = $pendingConcerns->fetch_assoc()): ?>
                        <li class="attention-list__item">
                            <div>
                                <?php if ($c['priority'] === 'High'): ?>
                                    <span class="badge emergency-status-pill emergency-status-new" style="font-size:0.7rem;"><?= htmlspecialchars($c['priority']) ?></span>
                                <?php else: ?>
                                    <span class="form-hint" style="font-size:0.75rem;"><?= htmlspecialchars($c['priority']) ?></span>
                                <?php endif; ?>
                                <strong><?= htmlspecialchars($c['title'] ?? 'Report') ?></strong>
                                <span class="form-hint"> · <?= htmlspecialchars($c['type']) ?> · <?= !empty($c['is_anonymous']) ? 'Anonymous' : htmlspecialchars($c['name']) ?> · <?= date('M j, Y', strtotime($c['created_at'])) ?></span>
                            </div>
                            <a href="report_detail.php?id=<?= (int) $c['id'] ?>" class="btn btn-secondary btn-sm">Open report</a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
