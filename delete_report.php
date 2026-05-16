<?php
session_start();
include "db.php";

require_once "includes/auth.php";
require_staff();

$id = (int) ($_GET['id'] ?? 0);

require_once __DIR__ . '/includes/uploads.php';
delete_concern_attachment_files($conn, $id);

$stmt = $conn->prepare("DELETE FROM concerns WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: manage_reports.php?deleted=1");
exit();
?>