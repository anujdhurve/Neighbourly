<?php
// ── includes/mark_notifications_read.php ─────────────
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$user_id = (int)$_SESSION['id'];
require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/notification_helper.php';

$data    = json_decode(file_get_contents('php://input'), true);
$notifId = isset($data['notif_id']) ? (int)$data['notif_id'] : 0;

if ($notifId > 0) {
    markNotificationRead($conn, $notifId, $user_id);
} else {
    markAllNotificationsRead($conn, $user_id);
}

$conn->close();
echo json_encode(['success' => true]);
