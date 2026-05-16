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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Formal Complaint Process - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner hero-banner--formal">
            <h2>Formal Complaint Process</h2>
            <p>When something serious happens—a faculty member treats you unfairly, a room stays dirty, or you feel wronged—you can file a <strong>formal complaint</strong>. It follows clear steps so your voice is heard and tracked.</p>
        </div>

        <div class="card">
            <h2>What you can report formally</h2>
            <div class="formal-rights-grid">
                <div class="formal-rights-item">
                    <span class="formal-rights-icon">👨‍🏫</span>
                    <h3>Faculty & staff</h3>
                    <p>Report teachers or staff who wronged you, were unfair, or behaved unprofessionally.</p>
                </div>
                <div class="formal-rights-item">
                    <span class="formal-rights-icon">🧹</span>
                    <h3>Dirty rooms & facilities</h3>
                    <p>Report unclean classrooms, restrooms, labs, or common areas that need attention.</p>
                </div>
                <div class="formal-rights-item">
                    <span class="formal-rights-icon">⚖️</span>
                    <h3>Being wronged</h3>
                    <p>Report unfair treatment, disrespect, or situations where you need an official investigation.</p>
                </div>
                <div class="formal-rights-item">
                    <span class="formal-rights-icon">📋</span>
                    <h3>Tracked & answered</h3>
                    <p>Unlike a quick note, formal complaints get acknowledgment, investigation, and a written response.</p>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>How the process works</h2>
            <p style="color:#64748b;margin-top:0;">This mirrors a professional complaint workflow—submit, get acknowledged, investigated, and receive an official answer.</p>
            <?= render_formal_timeline('Submitted') ?>
        </div>

        <div class="card formal-steps-card">
            <h2>How to file with Student Care</h2>
            <ol class="formal-numbered-steps">
                <li><strong>Try to resolve informally first</strong> — Talk to the person involved or your adviser if you feel safe doing so.</li>
                <li><strong>Submit a formal complaint</strong> — Use the form and include the room/building, faculty name (if known), date, and what outcome you want.</li>
                <li><strong>Get acknowledgment</strong> — Student Care confirms receipt within about <strong>5 business days</strong>.</li>
                <li><strong>Investigation</strong> — Staff may inspect rooms, speak with faculty, or review what happened.</li>
                <li><strong>Official response</strong> — You receive a written decision and any actions the school will take.</li>
                <li><strong>Appeal or escalate</strong> — If you disagree, you can appeal or ask to escalate to a Dean or Facilities Office.</li>
            </ol>
            <a href="file_formal_complaint.php" class="btn btn-primary" style="margin-top:16px;">File a Formal Complaint</a>
            <a href="submit_concern.php" class="btn btn-secondary" style="margin-top:16px;margin-left:8px;">Quick concern (informal)</a>
            <a href="student_dash.php" class="btn btn-secondary" style="margin-top:16px;margin-left:8px;">My reports</a>
        </div>
    </div>
</body>
</html>
