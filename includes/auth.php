<?php

function require_login() {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit();
    }
}

function is_staff_role($role) {
    return in_array($role, ['admin', 'guidance'], true);
}

function require_student() {
    require_login();
    if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'student') {
        header('Location: ' . (is_staff_role($_SESSION['user']['role'] ?? '') ? 'admin_dash.php' : 'login.php'));
        exit();
    }
}

function require_staff() {
    require_login();
    if (!is_staff_role($_SESSION['user']['role'] ?? '')) {
        header('Location: student_dash.php');
        exit();
    }
}

function staff_display_role() {
    return ($_SESSION['user']['role'] ?? '') === 'guidance' ? 'Guidance Office' : 'Admin Panel';
}
