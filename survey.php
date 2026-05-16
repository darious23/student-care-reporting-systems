<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_student();

$uid = (int) $_SESSION['user']['id'];
$today = date('Y-m-d');
$msg = '';

if ($_POST) {
    $mood = (int) ($_POST['mood_score'] ?? 0);
    $stress = (int) ($_POST['stress_level'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    if ($mood < 1 || $mood > 5 || $stress < 1 || $stress > 5) {
        $error = 'Please rate mood and stress from 1 to 5.';
    } else {
        $highRisk = ($mood <= 2 || $stress >= 4) ? 1 : 0;
        $stmt = $conn->prepare(
            "INSERT INTO mood_checkins (user_id, mood_score, stress_level, notes, is_high_risk, checkin_date)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE mood_score=VALUES(mood_score), stress_level=VALUES(stress_level),
             notes=VALUES(notes), is_high_risk=VALUES(is_high_risk)"
        );
        $stmt->bind_param('iiisis', $uid, $mood, $stress, $notes, $highRisk, $today);
        $stmt->execute();
        $msg = $highRisk
            ? 'Survey saved. Because your scores suggest high stress, guidance may reach out soon.'
            : 'Wellness survey saved. Thank you for checking in.';
    }
}

$history = $conn->prepare("SELECT * FROM mood_checkins WHERE user_id=? ORDER BY checkin_date DESC");
$history->bind_param('i', $uid);
$history->execute();
$rows = $history->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Wellness survey - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="card">
            <h1>Daily wellness survey</h1>
            <p class="page-subtitle">Quick self-check-in. Low mood or high stress may prompt caring outreach from guidance.</p>
        </div>
        <?php if (!empty($msg)): ?><p class="alert alert-success"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
        <?php if (!empty($error)): ?><p class="alert alert-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <div class="card form-narrow">
            <form method="POST" class="form-stack">
                <label>How is your mood today? (1 = very low, 5 = great)</label>
                <input type="range" name="mood_score" min="1" max="5" value="3" required>
                <label>Stress level (1 = calm, 5 = overwhelmed)</label>
                <input type="range" name="stress_level" min="1" max="5" value="3" required>
                <label>Notes (optional)</label>
                <textarea name="notes" rows="3" placeholder="Anything on your mind…"></textarea>
                <button type="submit" class="btn btn-primary btn-block">Submit survey</button>
            </form>
        </div>
        <div class="card">
            <h2>Your history</h2>
            <p class="form-hint">All past entries are kept so you can look back anytime.</p>
            <table>
                <tr><th>Date</th><th>Mood</th><th>Stress</th><th>Flag</th></tr>
                <?php while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['checkin_date']) ?></td>
                        <td><?= (int) $r['mood_score'] ?>/5</td>
                        <td><?= (int) $r['stress_level'] ?>/5</td>
                        <td><?= $r['is_high_risk'] ? '⚠️ Follow-up' : '—' ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>
