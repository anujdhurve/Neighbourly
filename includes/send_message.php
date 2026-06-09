<?php
// ── includes/send_message.php — FINAL VERSION ─────────
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$sender_id = (int)$_SESSION['id'];

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['receiver_id'], $data['message'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid input data']);
    exit();
}

$receiver_id = (int)$data['receiver_id'];
$message     = trim($data['message']);

if ($receiver_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid receiver']);
    exit();
}

if ($sender_id === $receiver_id) {
    echo json_encode(['success' => false, 'error' => 'Cannot message yourself']);
    exit();
}

if ($message === '') {
    echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
    exit();
}

if (mb_strlen($message) > 1000) {
    echo json_encode(['success' => false, 'error' => 'Message too long (max 1000 characters)']);
    exit();
}

require_once __DIR__ . '/../connection.php';

// ── Verify receiver exists ────────────────────────────
$chk = $conn->prepare("SELECT id FROM users WHERE id = ?");
$chk->bind_param("i", $receiver_id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Receiver not found']);
    exit();
}
$chk->close();

// ── Insert message ────────────────────────────────────
$stmt = $conn->prepare("
    INSERT INTO messages (sender_id, receiver_id, message, seen)
    VALUES (?, ?, ?, 0)
");
$stmt->bind_param("iis", $sender_id, $receiver_id, $message);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'error' => 'Failed to save message']);
    exit();
}
$msg_id = $stmt->insert_id; // save before closing
$stmt->close();
$conn->close();

// ── Pusher broadcast ──────────────────────────────────
try {
    require_once __DIR__ . '/vendor/autoload.php';
    $pusher = new Pusher\Pusher(
        '149d5000036ee6d6283a',
        'fa142b0e381d8edff81a',
        '1952604',
        ['cluster' => 'ap2']
    );

    $payload = [
        'sender'      => $sender_id,
        'receiver'    => $receiver_id,
        'message'     => $message,
        'msg_id'      => $msg_id,
    ];

    // Use single unified channel with sorted IDs — matches chat.php subscription
    $ch_min = min($sender_id, $receiver_id);
    $ch_max = max($sender_id, $receiver_id);
    $pusher->trigger("chat-channel-{$ch_min}-{$ch_max}", 'new-message', $payload);

} catch (Exception $e) {
    error_log('Pusher error in send_message: ' . $e->getMessage());
    // Message was saved to DB — don't fail the request just because Pusher failed
}

echo json_encode(['success' => true]);