<?php
// ── includes/handle_message_request.php — FINAL ───────
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = (int)$_SESSION['id'];
$raw     = file_get_contents('php://input');
$data    = json_decode($raw, true);

if (!$data || !isset($data['request_id'], $data['action'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit();
}

$request_id = (int)$data['request_id'];
$action     = trim($data['action']);

if ($request_id <= 0 || !in_array($action, ['accept', 'decline'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/notification_helper.php';

// ── Verify ownership ──────────────────────────────────
$chk = $conn->prepare("
    SELECT mr.request_id, mr.sender_id, mr.item_id,
           i.name         AS item_name,
           u.username     AS sender_username,
           owner.username AS owner_username
    FROM message_requests mr
    JOIN items i      ON mr.item_id      = i.id
    JOIN users u      ON mr.sender_id    = u.id
    JOIN users owner  ON mr.recipient_id = owner.id
    WHERE mr.request_id   = ?
      AND mr.recipient_id = ?
      AND mr.status       = 'pending'
");
$chk->bind_param("ii", $request_id, $user_id);
$chk->execute();
$req = $chk->get_result()->fetch_assoc();
$chk->close();

if (!$req) {
    echo json_encode(['success' => false, 'message' => 'Request not found or already handled']);
    exit();
}

$sender_id      = (int)$req['sender_id'];
$item_id        = (int)$req['item_id'];
$item_name      = $req['item_name'];
$owner_username = $req['owner_username'];
$status         = ($action === 'accept') ? 'accepted' : 'declined';

// ── Update status ─────────────────────────────────────
$upd = $conn->prepare("UPDATE message_requests SET status = ? WHERE request_id = ?");
$upd->bind_param("si", $status, $request_id);
if (!$upd->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to update request']);
    exit();
}
$upd->close();

// ── Notify sender ─────────────────────────────────────
if ($action === 'accept') {
    createNotification(
        $conn, $sender_id,
        'message_request_accepted',
        '✅ Message Request Accepted!',
        "{$owner_username} accepted your message request about \"{$item_name}\". You can now chat!",
        "/neighbourly/chat.php?user_id={$user_id}"
    );
} else {
    createNotification(
        $conn, $sender_id,
        'message_request_declined',
        '❌ Message Request Declined',
        "{$owner_username} declined your message request about \"{$item_name}\".",
        "/neighbourly/explore.php"
    );
}

$conn->close();
echo json_encode(['success' => true, 'message' => 'Message request ' . $status . '.']);
