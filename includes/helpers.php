<?php

function current_page() {
    return basename($_SERVER['PHP_SELF'] ?? '');
}

function nav_active($page) {
    return current_page() === $page ? ' active' : '';
}

function status_badge_class($status) {
    switch ($status) {
        case 'In Progress': return 'in-progress';
        case 'Resolved': return 'resolved';
        default: return 'pending';
    }
}

function priority_badge_class($priority) {
    switch ($priority) {
        case 'High': return 'priority-high';
        case 'Low': return 'priority-low';
        default: return 'priority-medium';
    }
}

function student_display_name($row) {
    return !empty($row['is_anonymous']) ? 'Anonymous Student' : htmlspecialchars($row['name'] ?? 'Student');
}

function truncate_text($text, $length = 80) {
    $text = trim($text);
    if (mb_strlen($text) <= $length) {
        return htmlspecialchars($text);
    }
    return htmlspecialchars(mb_substr($text, 0, $length)) . '…';
}

function concern_type_icon($type) {
    $icons = [
        'Bullying / Peer Conflict' => '⚡',
        'Harassment / Discrimination' => '🛡️',
        'Mental Health & Well-being' => '💚',
        'Academic Concern' => '📚',
        'Facility / Campus Issue' => '🏫',
        'Safety Concern' => '🚨',
        'Teacher / Staff Concern' => '👤',
        'Other' => '📋',
        'Formal Complaint' => '📋',
        'FERPA / Education Records Privacy' => '📋',
    ];
    return $icons[$type] ?? '📋';
}

function report_priority_card_class($priority) {
    switch ($priority) {
        case 'High': return 'report-card--high';
        case 'Low': return 'report-card--low';
        default: return 'report-card--medium';
    }
}

function emergency_status_badge_class($status) {
    switch ($status) {
        case 'New':
            return 'emergency-status-new';
        case 'Acknowledged':
            return 'emergency-status-ack';
        case 'Resolved':
            return 'emergency-status-resolved';
        default:
            return 'priority-medium';
    }
}

function emergency_card_modifier_class($status) {
    switch ($status) {
        case 'New':
            return 'emergency-card--new';
        case 'Acknowledged':
            return 'emergency-card--ack';
        case 'Resolved':
            return 'emergency-card--resolved';
        default:
            return '';
    }
}

function manage_reports_url($overrides = []) {
    $q = array_merge([
        'search' => $_GET['search'] ?? '',
        'status' => $_GET['status'] ?? '',
        'priority' => $_GET['priority'] ?? '',
        'view' => $_GET['view'] ?? 'cards',
        'formal' => $_GET['formal'] ?? $_GET['ferpa'] ?? '',
    ], $overrides);
    $q = array_filter($q, static function ($v) {
        return $v !== '' && $v !== null;
    });
    return 'manage_reports.php' . ($q ? '?' . http_build_query($q) : '');
}
