<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_once "includes/schema_extended.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$types = counseling_concern_types();
$msg = $_GET['msg'] ?? '';
$error = '';

if ($_POST) {
    $slotId = (int) ($_POST['slot_id'] ?? 0);
    $concernType = $_POST['concern_type'] ?? '';
    $notes = trim($_POST['student_notes'] ?? '');

    if (!in_array($concernType, $types, true)) {
        $error = 'Please select a concern type.';
    } elseif ($slotId <= 0) {
        $error = 'Please choose an available schedule.';
    } else {
        $slot = $conn->query("SELECT * FROM counseling_slots WHERE id=$slotId AND is_active=1")->fetch_assoc();
        if (!$slot || (int) $slot['booked_count'] >= (int) $slot['max_bookings']) {
            $error = 'That slot is no longer available.';
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO appointments (user_id, slot_id, concern_type, student_notes, status)
                 VALUES (?, ?, ?, ?, 'Pending')"
            );
            $stmt->bind_param('iiss', $uid, $slotId, $concernType, $notes);
            if ($stmt->execute()) {
                $conn->query("UPDATE counseling_slots SET booked_count = booked_count + 1 WHERE id = $slotId");
                header('Location: counseling.php?msg=booked');
                exit();
            }
            $error = 'Could not book appointment.';
        }
    }
}

if ($msg === 'booked') {
    $msg = 'Appointment request sent. Guidance will approve and may send a reminder.';
}

$slots = $conn->query(
    "SELECT * FROM counseling_slots
     WHERE is_active=1 AND slot_date >= CURDATE() AND booked_count < max_bookings
     ORDER BY slot_date ASC, time_start ASC"
);

$mine = $conn->prepare(
    "SELECT a.*, s.slot_date, s.time_start, s.time_end, s.counselor_name, s.location
     FROM appointments a
     JOIN counseling_slots s ON a.slot_id = s.id
     WHERE a.user_id = ?
     ORDER BY s.slot_date DESC LIMIT 10"
);
$mine->bind_param('i', $uid);
$mine->execute();
$myAppts = $mine->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Counseling Appointments</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner">
            <h2>Request Counseling</h2>
            <p>Book guidance meetings for academic stress, mental health, family problems, bullying, or career advice.</p>
        </div>

        <?php if ($msg): ?><p class="alert alert-success"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="alert alert-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <div class="card">
            <h2>My appointments</h2>
            <?php if ($myAppts->num_rows === 0): ?>
                <p class="form-hint">You have no counseling bookings yet.</p>
            <?php else: ?>
                <table>
                    <tr><th>Date</th><th>Time</th><th>Type</th><th>Status</th></tr>
                    <?php while ($a = $myAppts->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($a['slot_date'])) ?></td>
                            <td><?= date('g:i A', strtotime($a['time_start'])) ?> – <?= date('g:i A', strtotime($a['time_end'])) ?></td>
                            <td><?= htmlspecialchars($a['concern_type']) ?></td>
                            <td><span class="badge <?= status_badge_class($a['status'] === 'Approved' ? 'In Progress' : ($a['status'] === 'Completed' ? 'Resolved' : 'Pending')) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php endif; ?>
        </div>

        <div class="card form-narrow">
            <h2>Book available schedule</h2>
            <form method="POST" class="form-stack">
                <label>Concern type</label>
                <select name="concern_type" required>
                    <option value="">— Select —</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Available slot</label>
                <select name="slot_id" required>
                    <option value="">— Choose date & time —</option>
                    <?php while ($s = $slots->fetch_assoc()): ?>
                        <option value="<?= (int) $s['id'] ?>">
                            <?= date('M d', strtotime($s['slot_date'])) ?> · <?= date('g:i A', strtotime($s['time_start'])) ?> · <?= htmlspecialchars($s['counselor_name']) ?> @ <?= htmlspecialchars($s['location']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <label>Notes for counselor (optional)</label>
                <textarea name="student_notes" rows="3" placeholder="Anything you want them to know before the meeting"></textarea>
                <button type="submit" class="btn btn-primary btn-block">Request appointment</button>
            </form>
        </div>
    </div>
</body>
</html>
