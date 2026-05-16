<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_once "includes/schema_extended.php";
require_staff();

ensure_extended_schema($conn);

$id = (int) ($_GET['id'] ?? 0);
$students = [];
$dbError = '';
$student = null;
$concerns = [];
$appts = [];
$moods = [];
$emergencies = [];

if ($id <= 0) {
    $res = $conn->query(
        "SELECT id, name, email, created_at FROM users WHERE role = 'student' ORDER BY name ASC"
    );
    if ($res === false) {
        $dbError = $conn->error ?: 'Could not load students. Run install.php to set up the database.';
    } else {
        while ($row = $res->fetch_assoc()) {
            $students[] = $row;
        }
        $res->free();
    }
} else {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        header('Location: student_profile.php');
        exit();
    }

    $res = $conn->query("SELECT * FROM concerns WHERE user_id = " . (int) $id . " ORDER BY id DESC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $concerns[] = $row;
        }
        $res->free();
    }

    $res = @$conn->query(
        "SELECT a.*, s.slot_date, s.time_start
         FROM appointments a
         INNER JOIN counseling_slots s ON a.slot_id = s.id
         WHERE a.user_id = " . (int) $id . "
         ORDER BY s.slot_date DESC"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $appts[] = $row;
        }
        $res->free();
    }

    $res = @$conn->query(
        "SELECT * FROM mood_checkins WHERE user_id = " . (int) $id . " ORDER BY checkin_date DESC LIMIT 10"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $moods[] = $row;
        }
        $res->free();
    }

    $res = @$conn->query(
        "SELECT * FROM emergency_alerts WHERE user_id = " . (int) $id . " ORDER BY created_at DESC LIMIT 5"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $emergencies[] = $row;
        }
        $res->free();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Student Profile - Student Care</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <?php if ($dbError): ?>
            <p class="alert alert-error"><?= htmlspecialchars($dbError) ?></p>
            <a href="install.php" class="btn btn-primary">Run install.php</a>
        <?php elseif ($id <= 0): ?>
            <div class="card">
                <h1>Student profiles</h1>
                <p class="page-subtitle">View complaint history, counseling, wellness surveys, and chat with students.</p>
                <?php if (count($students) === 0): ?>
                    <p class="empty-cell">No student accounts registered yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <tr><th>Name</th><th>Email</th><th>Joined</th><th></th></tr>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['name']) ?></td>
                                    <td><?= htmlspecialchars($s['email']) ?></td>
                                    <td><?= !empty($s['created_at']) ? date('M d, Y', strtotime($s['created_at'])) : '—' ?></td>
                                    <td>
                                        <a href="student_profile.php?id=<?= (int) $s['id'] ?>" class="btn btn-secondary btn-sm">Profile</a>
                                        <a href="admin_messages.php?student_id=<?= (int) $s['id'] ?>" class="btn btn-primary btn-sm">Chat</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <a href="student_profile.php" class="btn btn-secondary btn-sm">&larr; All students</a>
                <h1><?= htmlspecialchars($student['name']) ?></h1>
                <p class="page-subtitle"><?= htmlspecialchars($student['email']) ?></p>
                <a href="admin_messages.php?student_id=<?= $id ?>" class="btn btn-primary">Open chat</a>
            </div>

            <div class="card">
                <h2>Concern &amp; complaint history</h2>
                <?php if (count($concerns) === 0): ?>
                    <p class="form-hint">No reports filed.</p>
                <?php else: ?>
                    <table>
                        <tr><th>Title</th><th>Type</th><th>Status</th><th></th></tr>
                        <?php foreach ($concerns as $c): ?>
                            <tr>
                                <td><?= htmlspecialchars($c['title'] ?? 'Report') ?></td>
                                <td><?= htmlspecialchars($c['type']) ?></td>
                                <td><?= htmlspecialchars($c['status']) ?></td>
                                <td><a href="report_detail.php?id=<?= (int) $c['id'] ?>">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Counseling appointments</h2>
                <?php if (count($appts) === 0): ?>
                    <p class="form-hint">No appointments. Add schedules under Appointments.</p>
                <?php else: ?>
                    <table>
                        <tr><th>Date</th><th>Type</th><th>Status</th></tr>
                        <?php foreach ($appts as $a): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($a['slot_date'])) ?></td>
                                <td><?= htmlspecialchars($a['concern_type']) ?></td>
                                <td><?= htmlspecialchars($a['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Wellness survey history</h2>
                <?php if (count($moods) === 0): ?>
                    <p class="form-hint">No survey entries yet.</p>
                <?php else: ?>
                    <table>
                        <tr><th>Date</th><th>Mood</th><th>Stress</th><th>Risk</th></tr>
                        <?php foreach ($moods as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['checkin_date']) ?></td>
                                <td><?= (int) $m['mood_score'] ?>/5</td>
                                <td><?= (int) $m['stress_level'] ?>/5</td>
                                <td><?= !empty($m['is_high_risk']) ? 'Yes' : 'No' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

            <?php if (count($emergencies) > 0): ?>
                <div class="card">
                    <h2>Emergency alerts</h2>
                    <?php foreach ($emergencies as $e): ?>
                        <p class="profile-emergency-row">
                            <strong><?= htmlspecialchars($e['alert_type']) ?></strong>
                            <span class="badge emergency-status-pill <?= htmlspecialchars(emergency_status_badge_class($e['status'])) ?>"><?= htmlspecialchars($e['status']) ?></span>
                            <span class="form-hint"><?= date('M d, Y', strtotime($e['created_at'])) ?></span>
                        </p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
