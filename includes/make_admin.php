<?php
// ── includes/make_admin.php ───────────────────────────
session_start();

if (!isset($_SESSION['id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../login.php');
    exit();
}

$target_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

// Prevent admin from demoting themselves via this endpoint
if ($target_id <= 0 || $target_id === (int)$_SESSION['id']) {
    header('Location: ../admin.php');
    exit();
}

require_once __DIR__ . '/../connection.php';

$stmt = $conn->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: ../admin.php');
exit();