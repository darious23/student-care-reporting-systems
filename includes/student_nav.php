<?php
if (!function_exists('nav_active')) {
    require_once __DIR__ . '/helpers.php';
}
$notifUnread = 0;
if (isset($conn) && isset($_SESSION['user']['id'])) {
    require_once __DIR__ . '/in_app_notify.php';
    $notifUnread = notification_unread_count($conn, (int) $_SESSION['user']['id']);
}
$onSurvey = current_page() === 'survey.php';
$onGuidanceSurveys = current_page() === 'student_surveys.php' || current_page() === 'take_guidance_survey.php';
$onNotif = current_page() === 'notification_center.php';
$onDashboard = in_array(current_page(), ['student_dash.php', 'view_report.php'], true);
$onFormal = in_array(current_page(), ['formal_complaint_process.php', 'file_formal_complaint.php'], true);
$onCounseling = current_page() === 'counseling.php';
$onChat = current_page() === 'messages.php';
?>
<div class="sidebar">
    <h2>🎓 Student Care</h2>
    <p class="sidebar-user"><?= htmlspecialchars($_SESSION['user']['name'] ?? 'Student') ?></p>
    <a href="student_dash.php" class="<?= $onDashboard ? 'active' : '' ?>">Dashboard</a>
    <a href="emergency_alert.php" class="nav-emergency">🚨 Emergency Alert</a>
    <a href="submit_concern.php" class="<?= trim(nav_active('submit_concern.php')) ?>">Submit Concern</a>
    <a href="formal_complaint_process.php" class="<?= $onFormal ? 'active' : '' ?>">Formal Complaints</a>
    <a href="counseling.php" class="<?= $onCounseling ? 'active' : '' ?>">Counseling</a>
    <a href="messages.php" class="<?= $onChat ? 'active' : '' ?>">Chat Guidance</a>
    <a href="notification_center.php" class="<?= $onNotif ? 'active' : '' ?><?= $notifUnread ? ' nav-notify--has' : '' ?>">Notifications<?php if ($notifUnread): ?><span class="nav-notify-badge"><?= (int) $notifUnread ?></span><?php endif; ?></a>
    <a href="survey.php" class="<?= $onSurvey ? 'active' : '' ?>">Wellness survey</a>
    <a href="student_surveys.php" class="<?= $onGuidanceSurveys ? 'active' : '' ?>">Guidance surveys</a>
    <a href="feedback.php" class="<?= trim(nav_active('feedback.php')) ?>">Feedback</a>
    <a href="announcements.php" class="<?= trim(nav_active('announcements.php')) ?>">Announcements</a>
    <a href="resources.php" class="<?= trim(nav_active('resources.php')) ?>">Resources</a>
    <a href="logout.php" class="nav-logout">Logout</a>
</div>
