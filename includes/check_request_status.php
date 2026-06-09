<?php
// ── includes/check_request_status.php — FINAL VERSION ─
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$sender_id = (int)$_SESSION['id'];

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['item_id'], $data['recipient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

$item_id      = (int)$data['item_id'];
$recipient_id = (int)$data['recipient_id'];

if ($item_id <= 0 || $recipient_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

require_once __DIR__ . '/../connection.php';

// ── Check accepted message request ────────────────────
// Allow viewing if:
// 1. Message request was accepted, OR
// 2. Item request was accepted (they've already exchanged the item)
$stmt = $conn->prepare("
    SELECT request_id FROM message_requests
    WHERE sender_id = ? AND recipient_id = ? AND item_id = ? AND status = 'accepted'
    LIMIT 1
");
$stmt->bind_param("iii", $sender_id, $recipient_id, $item_id);
$stmt->execute();
$stmt->store_result();
$msgAccepted = $stmt->num_rows > 0;
$stmt->close();

// Also check item request accepted (fallback)
if (!$msgAccepted) {
    $stmt2 = $conn->prepare("
        SELECT request_id FROM item_requests
        WHERE sender_id = ? AND recipient_id = ? AND item_id = ? AND status = 'accepted'
        LIMIT 1
    ");
    $stmt2->bind_param("iii", $sender_id, $recipient_id, $item_id);
    $stmt2->execute();
    $stmt2->store_result();
    $msgAccepted = $stmt2->num_rows > 0;
    $stmt2->close();
}

$conn->close();

echo json_encode(['success' => $msgAccepted]);
