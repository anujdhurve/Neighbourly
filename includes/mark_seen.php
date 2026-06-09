<?php
// ── includes/mark_seen.php ────────────────────────────
// Handles two states:
// 'delivered' — receiver opened the chat (double grey ticks)
// 'read'      — receiver is actively viewing + message received (double blue ticks)
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$receiver_id = (int)$_SESSION['id'];
$data        = json_decode(file_get_contents('php://input'), true);
$sender_id   = isset($data['sender_id']) ? (int)$data['sender_id'] : 0;
$action      = isset($data['action'])    ? trim($data['action'])    : 'read';

if ($sender_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid sender']);
    exit();
}

require_once __DIR__ . '/../connection.php';

// Pusher setup
require_once __DIR__ . '/vendor/autoload.php';
$pusher = new Pusher\Pusher(
    '149d5000036ee6d6283a',
    'fa142b0e381d8edff81a',
    '1952604',
    ['cluster' => 'ap2']
);

$ch_min  = min($sender_id, $receiver_id);
$ch_max  = max($sender_id, $receiver_id);
$channel = "chat-channel-{$ch_min}-{$ch_max}";

if ($action === 'delivered') {
    // ── Delivered: receiver opened chat ──────────────────
    // Don't mark as seen yet — just notify sender of delivery
    // Only trigger if there are unread messages
    $chk = $conn->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ? AND receiver_id = ? AND seen = 0");
    $chk->bind_param("ii", $sender_id, $receiver_id);
    $chk->execute();
    $chk->bind_result($unread);
    $chk->fetch();
    $chk->close();
    $conn->close();

    if ($unread > 0) {
        try {
            $pusher->trigger($channel, 'messages-delivered', [
                'delivered_to' => $receiver_id,
                'sender_id'    => $sender_id,
            ]);
        } catch (Exception $e) {
            error_log('Pusher delivered error: ' . $e->getMessage());
        }
    }

    echo json_encode(['success' => true, 'action' => 'delivered', 'unread' => $unread]);

} else {
    // ── Read: receiver is actively in chat ────────────────
    // Mark all unread messages from sender as seen
    $stmt = $conn->prepare("UPDATE messages SET seen = 1 WHERE sender_id = ? AND receiver_id = ? AND seen = 0");
    $stmt->bind_param("ii", $sender_id, $receiver_id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    $conn->close();

    // Trigger seen event so sender's ticks turn blue
    if ($affected > 0) {
        try {
            $pusher->trigger($channel, 'messages-seen', [
                'seen_by'   => $receiver_id,
                'sender_id' => $sender_id,
            ]);
        } catch (Exception $e) {
            error_log('Pusher seen error: ' . $e->getMessage());
        }
    }

    echo json_encode(['success' => true, 'action' => 'read', 'marked' => $affected]);
}