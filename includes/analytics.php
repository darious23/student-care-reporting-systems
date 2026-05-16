<?php

function analytics_concerns_by_status($conn) {
    $out = ['Pending' => 0, 'In Progress' => 0, 'Resolved' => 0];
    $res = $conn->query("SELECT status, COUNT(*) AS c FROM concerns GROUP BY status");
    while ($row = $res->fetch_assoc()) {
        $out[$row['status']] = (int) $row['c'];
    }
    return $out;
}

function analytics_concerns_by_type($conn, $limit = 8) {
    $out = [];
    $res = $conn->query(
        "SELECT type, COUNT(*) AS c FROM concerns GROUP BY type ORDER BY c DESC LIMIT " . (int) $limit
    );
    while ($row = $res->fetch_assoc()) {
        $out[$row['type']] = (int) $row['c'];
    }
    return $out;
}

function analytics_monthly_concerns($conn) {
    $out = ['labels' => [], 'values' => []];
    $res = $conn->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c
         FROM concerns
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         GROUP BY ym ORDER BY ym ASC"
    );
    while ($row = $res->fetch_assoc()) {
        $out['labels'][] = $row['ym'];
        $out['values'][] = (int) $row['c'];
    }
    return $out;
}

function analytics_summary_counts($conn) {
    $counts = [
        'students' => 0,
        'open_concerns' => 0,
        'pending_appointments' => 0,
        'new_emergencies' => 0,
        'high_risk_mood' => 0,
        'unread_chats' => 0,
    ];
    $counts['students'] = (int) $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'];
    $counts['open_concerns'] = (int) $conn->query("SELECT COUNT(*) AS c FROM concerns WHERE status != 'Resolved'")->fetch_assoc()['c'];
    $r = @$conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status='Pending'");
    if ($r) {
        $counts['pending_appointments'] = (int) $r->fetch_assoc()['c'];
    }
    $r = @$conn->query("SELECT COUNT(*) AS c FROM emergency_alerts WHERE status='New'");
    if ($r) {
        $counts['new_emergencies'] = (int) $r->fetch_assoc()['c'];
    }
    $r = @$conn->query("SELECT COUNT(*) AS c FROM mood_checkins WHERE is_high_risk=1 AND checkin_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    if ($r) {
        $counts['high_risk_mood'] = (int) $r->fetch_assoc()['c'];
    }
    $r = @$conn->query("SELECT COUNT(*) AS c FROM chat_messages WHERE is_read_by_staff=0 AND sender_user_id IN (SELECT id FROM users WHERE role='student')");
    if ($r) {
        $counts['unread_chats'] = (int) $r->fetch_assoc()['c'];
    }
    return $counts;
}
