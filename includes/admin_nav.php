<?php
if (!function_exists('nav_active')) {
    require_once __DIR__ . '/helpers.php';
}
if (!function_exists('staff_display_role')) {
    require_once __DIR__ . '/auth.php';
}
$notifUnread = 0;
$attentionCount = 0;
$immediateEmergencyCount = 0;
if (isset($conn) && isset($_SESSION['user']['id'])) {
    require_once __DIR__ . '/in_app_notify.php';
    $notifUnread = notification_unread_count($conn, (int) $_SESSION['user']['id']);
    $attentionCount = staff_attention_items_count($conn);
    $immediateEmergencyCount = staff_immediate_emergency_count($conn);
}
$onAttention = current_page() === 'staff_attention.php';
$onSurveys = current_page() === 'manage_surveys.php';
$onNotif = current_page() === 'notification_center.php';
$onReports = in_array(current_page(), ['manage_reports.php', 'report_detail.php'], true);
$onCases = current_page() === 'admin_dash.php';
$onChat = current_page() === 'admin_messages.php';
$onAppts = current_page() === 'manage_appointments.php';
$onEmerg = current_page() === 'manage_emergencies.php';
?>
<div class="sidebar">
    <h2>🛡️ Student Care</h2>
    <p class="sidebar-user"><?= htmlspecialchars(staff_display_role()) ?></p>
    <a href="staff_attention.php" class="sidebar-bell <?= $onAttention ? 'active' : '' ?><?= $attentionCount ? ' sidebar-bell--ring' : '' ?>" title="New emergency alerts and pending complaints" aria-label="<?= $attentionCount > 0 ? (int) $attentionCount . ' new emergencies or pending complaints' : 'No urgent alerts' ?>">
        <span class="sidebar-bell__glyph" aria-hidden="true">🔔</span>
        <span class="sidebar-bell__text">Alerts</span>
        <?php if ($attentionCount > 0): ?>
            <span class="sidebar-bell__count"><?= (int) $attentionCount ?></span>
        <?php endif; ?>
    </a>
    <a href="admin_dash.php" class="<?= $onCases ? 'active' : '' ?>">Dashboard & Charts</a>
    <a href="manage_reports.php" class="<?= $onReports ? 'active' : '' ?>">Manage Reports</a>
    <a href="manage_emergencies.php" class="sidebar-emergency <?= $onEmerg ? 'active' : '' ?><?= $immediateEmergencyCount ? ' sidebar-emergency--urgent' : '' ?>" title="<?= $immediateEmergencyCount ? (int) $immediateEmergencyCount . ' immediate safety alert(s) need response' : 'No new immediate alerts' ?>" aria-label="Emergency alerts<?= $immediateEmergencyCount ? ', ' . (int) $immediateEmergencyCount . ' new' : '' ?>">
        <span class="sidebar-emergency__bell" aria-hidden="true">
            <svg class="sidebar-emergency__bell-svg" viewBox="0 0 24 24" width="20" height="20" role="presentation" focusable="false">
                <path fill="currentColor" d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
            </svg>
        </span>
        <span class="sidebar-emergency__label">Emergency Alerts</span>
        <?php if ($immediateEmergencyCount > 0): ?>
            <span class="sidebar-emergency__badge"><?= (int) $immediateEmergencyCount ?></span>
        <?php endif; ?>
    </a>
    <a href="admin_messages.php" class="<?= $onChat ? 'active' : '' ?>">Student Chat</a>
    <a href="notification_center.php" class="<?= $onNotif ? 'active' : '' ?><?= $notifUnread ? ' nav-notify--has' : '' ?>">Notifications<?php if ($notifUnread): ?><span class="nav-notify-badge"><?= (int) $notifUnread ?></span><?php endif; ?></a>
    <a href="manage_appointments.php" class="<?= $onAppts ? 'active' : '' ?>">Appointments</a>
    <a href="student_profile.php" class="<?= trim(nav_active('student_profile.php')) ?>">Student Profiles</a>
    <a href="manage_surveys.php" class="<?= $onSurveys ? 'active' : '' ?>">Guidance surveys</a>
    <a href="manage_feedback.php">Feedback</a>
    <a href="manage_announcements.php">Announcements</a>
    <a href="export_reports.php">Export PDF</a>
    <a href="logout.php" class="nav-logout">Logout</a>
</div>
