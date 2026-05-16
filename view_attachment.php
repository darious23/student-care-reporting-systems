<?php
session_start();
include "db.php";
require_once "includes/uploads.php";

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found');
}

$stmt = $conn->prepare(
    "SELECT concern_attachments.*, concerns.user_id
     FROM concern_attachments
     JOIN concerns ON concern_attachments.concern_id = concerns.id
     WHERE concern_attachments.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$att = $stmt->get_result()->fetch_assoc();

if (!$att) {
    http_response_code(404);
    exit('Not found');
}

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit('Forbidden');
}

$isAdmin = in_array($_SESSION['user']['role'] ?? '', ['admin', 'guidance'], true);
$isOwner = (int) $_SESSION['user']['id'] === (int) $att['user_id'];
if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('Forbidden');
}

$path = concern_uploads_base_dir() . '/' . (int) $att['concern_id'] . '/' . $att['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('File missing');
}

$allowed = concern_allowed_image_types();
$mime = $att['mime_type'];
if (!isset($allowed[$mime])) {
    http_response_code(403);
    exit('Forbidden');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . str_replace('"', '', $att['original_name']) . '"');
header('Cache-Control: private, max-age=3600');
readfile($path);
exit();
