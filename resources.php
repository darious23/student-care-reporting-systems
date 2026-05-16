<?php
session_start();
include "db.php";
include "includes/helpers.php";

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
    <title>Support & Tips - Student Care</title>
</head>
<body>
    <?php include "includes/student_nav.php"; ?>
    <div class="main">
        <div class="hero-banner">
            <h2>Building Confidence & Getting Support</h2>
            <p>Speaking up takes courage. These tips and resources can help you feel more prepared before and after you file a concern.</p>
        </div>

        <div class="resource-grid">
            <div class="resource-item">
                <h3>Before you report</h3>
                <ul>
                    <li>Write down key facts: what happened, when, where, and who was involved.</li>
                    <li>Use <strong>anonymous mode</strong> if you are worried about being identified.</li>
                    <li>Choose <strong>High urgency</strong> only for safety threats or emergencies.</li>
                </ul>
            </div>
            <div class="resource-item">
                <h3>After you report</h3>
                <ul>
                    <li>Check your dashboard for status updates and staff responses.</li>
                    <li>You can talk to a trusted teacher, counselor, or parent in addition to this system.</li>
                    <li>Retaliation for reporting is not allowed—tell us if you experience it.</li>
                </ul>
            </div>
            <div class="resource-item">
                <h3>Confidence reminders</h3>
                <p>Your feelings are valid. Asking for help is a sign of strength, not weakness. Many students use this portal every semester—you are not the only one who needs support.</p>
            </div>
            <div class="resource-item resource-item--formal">
                <h3>Formal complaints</h3>
                <p>Wronged by faculty, dirty rooms, or unfair treatment? File a formal complaint with tracked steps—acknowledgment, investigation, and a written response.</p>
                <a href="formal_complaint_process.php" class="btn btn-primary btn-sm" style="margin-top:10px;">Formal complaint process</a>
            </div>
            <div class="resource-item">
                <h3>Campus contacts</h3>
                <p><strong>Guidance Office:</strong> Visit during office hours or email your counselor.</p>
                <p><strong>Emergency:</strong> If you or someone else is in immediate danger, contact campus security or local emergency services first, then file a report here.</p>
            </div>
        </div>

        <div class="card" style="margin-top:24px;">
            <h2>Ready to speak up?</h2>
            <p style="color:#64748b;">Our team reads every report with care and confidentiality.</p>
            <a href="submit_concern.php" class="btn btn-primary">Submit a Concern</a>
        </div>
    </div>
</body>
</html>
