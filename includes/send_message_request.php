<?php
// ── includes/send_message_request.php — FINAL VERSION ─
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$sender_id = (int)$_SESSION['id'];

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['item_id'], $data['recipient_id'], $data['message'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit();
}

$recipient_id = (int)$data['recipient_id'];
$item_id      = (int)$data['item_id'];
$message      = trim($data['message']);

if ($recipient_id <= 0 || $item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

if ($sender_id === $recipient_id) {
    echo json_encode(['success' => false, 'message' => 'You cannot message yourself']);
    exit();
}

if (empty($message) || mb_strlen($message) > 500) {
    echo json_encode(['success' => false, 'message' => 'Invalid message']);
    exit();
}

$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../connection.php';

// ── Prevent duplicate pending requests ────────────────
$dup = $conn->prepare("
    SELECT request_id FROM message_requests
    WHERE sender_id = ? AND recipient_id = ? AND item_id = ? AND status = 'pending'
");
$dup->bind_param("iii", $sender_id, $recipient_id, $item_id);
$dup->execute();
$dup->store_result();
if ($dup->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'You already have a pending message request for this item']);
    exit();
}
$dup->close();

// ── Insert request ────────────────────────────────────
$ins = $conn->prepare("
    INSERT INTO message_requests (sender_id, recipient_id, item_id, message, status)
    VALUES (?, ?, ?, ?, 'pending')
");
$ins->bind_param("iiis", $sender_id, $recipient_id, $item_id, $message);
if (!$ins->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to send request. Please try again.']);
    exit();
}
$new_request_id = $ins->insert_id;
$ins->close();

// ── Fetch sender + item for notification ──────────────
$snd = $conn->prepare("SELECT username FROM users WHERE id = ?");
$snd->bind_param("i", $sender_id);
$snd->execute();
$sender = $snd->get_result()->fetch_assoc();
$snd->close();

$itm = $conn->prepare("SELECT name FROM items WHERE id = ?");
$itm->bind_param("i", $item_id);
$itm->execute();
$item = $itm->get_result()->fetch_assoc();
$itm->close();

$conn->close();

// ── Pusher notification ───────────────────────────────
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $pusher = new Pusher\Pusher(
        '149d5000036ee6d6283a',
        'fa142b0e381d8edff81a',
        '1952604',
        ['cluster' => 'ap2']
    );
    $pusher->trigger('notifications-channel', 'new-notification', [
        'type'            => 'message_request',
        'request_id'      => $new_request_id,
        'sender_id'       => $sender_id,
        'sender_username' => $sender['username'] ?? '',
        'item_id'         => $item_id,
        'item_name'       => $item['name']       ?? '',
        'recipient_id'    => $recipient_id,
    ]);
} catch (Exception $e) {
    error_log('Pusher error in send_message_request: ' . $e->getMessage());
}

echo json_encode(['success' => true, 'message' => 'Message request sent successfully!']);
