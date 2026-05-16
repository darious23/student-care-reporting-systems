<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_staff();

if ($_POST) {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'New';
    if (in_array($status, ['New', 'Acknowledged', 'Resolved'], true) && $id > 0) {
        $prev = $conn->prepare('SELECT user_id, status FROM emergency_alerts WHERE id = ?');
        $prev->bind_param('i', $id);
        $prev->execute();
        $before = $prev->get_result()->fetch_assoc();
        $stmt = $conn->prepare("UPDATE emergency_alerts SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        if ($before && $before['status'] !== $status) {
            require_once __DIR__ . '/includes/in_app_notify.php';
            notify_student_emergency_status($conn, (int) $before['user_id'], $status, $id);
        }
    }
    header('Location: manage_emergencies.php');
    exit();
}

require_once __DIR__ . '/includes/in_app_notify.php';
$immediateEmergencyCount = staff_immediate_emergency_count($conn);

$list = $conn->query(
    "SELECT e.*, u.name, u.email FROM emergency_alerts e
     JOIN users u ON e.user_id = u.id
     ORDER BY FIELD(e.status,'New','Acknowledged','Resolved'), e.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Emergency Alerts</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card emergency-alerts-intro <?= $immediateEmergencyCount > 0 ? 'emergency-alerts-intro--urgent' : '' ?>">
            <div class="emergency-alerts-intro__top">
                <div>
                    <h1>Emergency &amp; Safety Alerts</h1>
                    <p class="page-subtitle">Immediate student alerts — violence, harassment, emergencies, safety threats.</p>
                </div>
                <div class="emergency-alerts-intro__bell-wrap" title="<?= $immediateEmergencyCount > 0 ? (int) $immediateEmergencyCount . ' new alert(s) need immediate attention' : 'No new immediate alerts' ?>">
                    <span class="emergency-page-bell <?= $immediateEmergencyCount > 0 ? 'emergency-page-bell--red' : 'emergency-page-bell--idle' ?>" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="28" height="28" focusable="false">
                            <path fill="currentColor" d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                        </svg>
                    </span>
                    <?php if ($immediateEmergencyCount > 0): ?>
                        <span class="emergency-page-bell__count"><?= (int) $immediateEmergencyCount ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="report-cards-grid">
            <?php while ($e = $list->fetch_assoc()): ?>
                <article class="report-card report-card--high emergency-card <?= htmlspecialchars(emergency_card_modifier_class($e['status'])) ?>">
                    <div class="report-card__accent"></div>
                    <h3><?= htmlspecialchars($e['alert_type']) ?></h3>
                    <p><strong><?= htmlspecialchars($e['name']) ?></strong> · <?= date('M d, Y g:i A', strtotime($e['created_at'])) ?></p>
                    <?php if ($e['location_info']): ?><p>Location: <?= htmlspecialchars($e['location_info']) ?></p><?php endif; ?>
                    <?php if ($e['classroom']): ?><p>Room: <?= htmlspecialchars($e['classroom']) ?></p><?php endif; ?>
                    <?php if ($e['description']): ?><p><?= nl2br(htmlspecialchars($e['description'])) ?></p><?php endif; ?>
                    <span class="badge emergency-status-pill <?= htmlspecialchars(emergency_status_badge_class($e['status'])) ?>"><?= htmlspecialchars($e['status']) ?></span>
                    <form method="POST" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                        <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                        <select name="status">
                            <?php foreach (['New','Acknowledged','Resolved'] as $st): ?>
                                <option value="<?= $st ?>" <?= $e['status']===$st?'selected':'' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary btn-sm">Update</button>
                        <a href="admin_messages.php?student_id=<?= (int) $e['user_id'] ?>" class="btn btn-secondary btn-sm">Chat student</a>
                    </form>
                </article>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
