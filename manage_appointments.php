<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/auth.php";
require_once "includes/schema_extended.php";
require_staff();

$msg = $_GET['msg'] ?? '';

if ($_POST) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_slot') {
        $date = $_POST['slot_date'] ?? '';
        $start = $_POST['time_start'] ?? '';
        $end = $_POST['time_end'] ?? '';
        $counselor = trim($_POST['counselor_name'] ?? 'Guidance Counselor');
        $loc = trim($_POST['location'] ?? 'Guidance Office');
        $max = max(1, (int) ($_POST['max_bookings'] ?? 1));
        $stmt = $conn->prepare(
            "INSERT INTO counseling_slots (slot_date, time_start, time_end, counselor_name, location, max_bookings)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssssi', $date, $start, $end, $counselor, $loc, $max);
        $stmt->execute();
        header('Location: manage_appointments.php?msg=slot');
        exit();
    }
    if ($action === 'update_appt') {
        $aid = (int) ($_POST['appointment_id'] ?? 0);
        $status = $_POST['status'] ?? 'Pending';
        $notes = trim($_POST['confidential_notes'] ?? '');
        $reminder = isset($_POST['reminder_sent']) ? 1 : 0;
        $allowed = ['Pending', 'Approved', 'Cancelled', 'Completed'];
        if (in_array($status, $allowed, true)) {
            $stmt = $conn->prepare(
                "UPDATE appointments SET status=?, confidential_notes=?, reminder_sent=? WHERE id=?"
            );
            $stmt->bind_param('ssii', $status, $notes, $reminder, $aid);
            $stmt->execute();
            if ($reminder && $status === 'Approved') {
                // In-app reminder flag; email/SMS would hook here
            }
        }
        header('Location: manage_appointments.php?msg=updated');
        exit();
    }
}

$slots = $conn->query("SELECT * FROM counseling_slots ORDER BY slot_date DESC, time_start ASC LIMIT 40");
$appts = $conn->query(
    "SELECT a.*, u.name, u.email, s.slot_date, s.time_start, s.time_end, s.location
     FROM appointments a
     JOIN users u ON a.user_id = u.id
     JOIN counseling_slots s ON a.slot_id = s.id
     ORDER BY a.created_at DESC LIMIT 50"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Appointments - Admin</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Counseling & Appointments</h1>
            <p class="page-subtitle">Create schedules, approve bookings, confidential notes, reminders.</p>
            <?php if ($msg === 'slot'): ?><p class="alert alert-success">New schedule slot added.</p><?php endif; ?>
            <?php if ($msg === 'updated'): ?><p class="alert alert-success">Appointment updated.</p><?php endif; ?>
        </div>

        <div class="card">
            <h2>Add available schedule</h2>
            <form method="POST" class="filter-bar">
                <input type="hidden" name="action" value="add_slot">
                <input type="date" name="slot_date" required>
                <input type="time" name="time_start" required>
                <input type="time" name="time_end" required>
                <input type="text" name="counselor_name" placeholder="Counselor name" value="Guidance Counselor">
                <input type="text" name="location" placeholder="Location" value="Guidance Office">
                <input type="number" name="max_bookings" value="1" min="1" max="10" style="width:70px;">
                <button type="submit" class="btn btn-primary">Add slot</button>
            </form>
        </div>

        <div class="card">
            <h2>Appointment requests</h2>
            <div class="table-wrap">
                <table>
                    <tr><th>Student</th><th>Date</th><th>Type</th><th>Status</th><th>Actions</th></tr>
                    <?php while ($a = $appts->fetch_assoc()): ?>
                        <tr>
                            <td><a href="student_profile.php?id=<?= (int) $a['user_id'] ?>"><?= htmlspecialchars($a['name']) ?></a></td>
                            <td><?= date('M d', strtotime($a['slot_date'])) ?> <?= date('g:i A', strtotime($a['time_start'])) ?></td>
                            <td><?= htmlspecialchars($a['concern_type']) ?></td>
                            <td><?= htmlspecialchars($a['status']) ?></td>
                            <td>
                                <form method="POST" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                    <input type="hidden" name="action" value="update_appt">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                    <select name="status">
                                        <?php foreach (['Pending','Approved','Cancelled','Completed'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label><input type="checkbox" name="reminder_sent" <?= $a['reminder_sent']?'checked':'' ?>> Reminder sent</label>
                                    <button class="btn btn-primary btn-sm">Save</button>
                                </form>
                                <details style="margin-top:8px;">
                                    <summary>Confidential notes</summary>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_appt">
                                        <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                        <input type="hidden" name="status" value="<?= htmlspecialchars($a['status']) ?>">
                                        <textarea name="confidential_notes" rows="2"><?= htmlspecialchars($a['confidential_notes'] ?? '') ?></textarea>
                                        <button class="btn btn-secondary btn-sm">Save notes</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
