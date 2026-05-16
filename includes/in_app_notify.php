<?php

function notification_unread_count(mysqli $conn, int $userId): int {
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM in_app_notifications WHERE user_id = ? AND is_read = 0');
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['c'] ?? 0);
}

function notification_insert(mysqli $conn, int $userId, string $type, string $title, string $body = '', ?string $linkUrl = null, ?int $refId = null): void {
    $stmt = $conn->prepare(
        'INSERT INTO in_app_notifications (user_id, type, title, body, link_url, ref_id) VALUES (?,?,?,?,?,?)'
    );
    if (!$stmt) {
        return;
    }
    $ref = $refId ?? 0;
    $stmt->bind_param('issssi', $userId, $type, $title, $body, $linkUrl, $ref);
    $stmt->execute();
    $stmt->close();
}

function notify_all_staff(mysqli $conn, string $type, string $title, string $body, ?string $linkUrl = null, ?int $refId = null): void {
    $res = $conn->query("SELECT id FROM users WHERE role IN ('admin','guidance')");
    if (!$res) {
        return;
    }
    while ($row = $res->fetch_assoc()) {
        notification_insert($conn, (int) $row['id'], $type, $title, $body, $linkUrl, $refId);
    }
    $res->free();
}

function notify_all_students(mysqli $conn, string $type, string $title, string $body, ?string $linkUrl = null, ?int $refId = null): void {
    $res = $conn->query("SELECT id FROM users WHERE role = 'student'");
    if (!$res) {
        return;
    }
    while ($row = $res->fetch_assoc()) {
        notification_insert($conn, (int) $row['id'], $type, $title, $body, $linkUrl, $refId);
    }
    $res->free();
}

function staff_attention_items_count(mysqli $conn): int {
    return staff_immediate_emergency_count($conn) + staff_pending_concern_count($conn);
}

function staff_immediate_emergency_count(mysqli $conn): int {
    $r = @$conn->query(
        "SELECT COUNT(*) AS c FROM emergency_alerts
         WHERE status = 'New'
         AND alert_type IN ('Violence','Harassment','Emergency','Safety Threat')"
    );
    if (!$r) {
        return 0;
    }
    $row = $r->fetch_assoc();
    $r->free();
    return (int) ($row['c'] ?? 0);
}

function staff_pending_concern_count(mysqli $conn): int {
    $r = @$conn->query("SELECT COUNT(*) AS c FROM concerns WHERE status = 'Pending'");
    if (!$r) {
        return 0;
    }
    $row = $r->fetch_assoc();
    $r->free();
    return (int) ($row['c'] ?? 0);
}

function notify_staff_new_concern(mysqli $conn, int $concernId, string $title, string $priority, bool $isFormal = false): void {
    $headline = $isFormal ? 'New formal complaint' : 'New concern / complaint';
    $prefix = ($priority === 'High') ? '[High priority] ' : '';
    $body = $prefix . mb_substr($title, 0, 200);
    $type = $isFormal ? 'concern_formal' : 'concern_new';
    $url = 'report_detail.php?id=' . $concernId;
    notify_all_staff($conn, $type, $headline, $body, $url, $concernId);
}

function notify_staff_new_emergency(mysqli $conn, int $alertId, string $studentName, string $alertType): void {
    $title = 'New emergency alert';
    $body = $studentName . ' submitted ' . $alertType . '. Open Emergency Alerts to respond.';
    notify_all_staff($conn, 'emergency_new', $title, $body, 'manage_emergencies.php', $alertId);
}

function notify_student_emergency_status(mysqli $conn, int $studentUserId, string $status, int $alertId): void {
    $title = 'Emergency alert update';
    $body = 'Your safety alert status is now: ' . $status . '.';
    notification_insert($conn, $studentUserId, 'emergency_update', $title, $body, 'student_dash.php', $alertId);
}

function notify_students_new_guidance_survey(mysqli $conn, int $surveyId, string $surveyTitle): void {
    $title = 'New guidance survey';
    $body = 'Please complete: ' . $surveyTitle;
    notify_all_students($conn, 'guidance_survey', $title, $body, 'student_surveys.php', $surveyId);
}
