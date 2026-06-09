<?php
// ── includes/handle_item_request.php — FINAL ──────────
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

// ── Verify request belongs to this user & is pending ──
$chk = $conn->prepare("
    SELECT ir.request_id, ir.item_id, ir.sender_id,
           i.name          AS item_name,
           u.username      AS sender_username,
           owner.username  AS owner_username
    FROM item_requests ir
    JOIN items i       ON ir.item_id      = i.id
    JOIN users u       ON ir.sender_id    = u.id
    JOIN users owner   ON ir.recipient_id = owner.id
    WHERE ir.request_id   = ?
      AND ir.recipient_id = ?
      AND ir.status       = 'pending'
");
$chk->bind_param("ii", $request_id, $user_id);
$chk->execute();
$req = $chk->get_result()->fetch_assoc();
$chk->close();

if (!$req) {
    echo json_encode(['success' => false, 'message' => 'Request not found or already handled']);
    exit();
}

$item_id        = (int)$req['item_id'];
$sender_id      = (int)$req['sender_id'];
$item_name      = $req['item_name'];
$owner_username = $req['owner_username'];
$status         = ($action === 'accept') ? 'accepted' : 'declined';

// ── Update request status ─────────────────────────────
$upd = $conn->prepare("UPDATE item_requests SET status = ? WHERE request_id = ?");
$upd->bind_param("si", $status, $request_id);
if (!$upd->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to update request']);
    exit();
}
$upd->close();

if ($action === 'accept') {
    // ── Update item ───────────────────────────────────
    $updItem = $conn->prepare("UPDATE items SET status = 'Unavailable', shared_to_id = ? WHERE id = ?");
    $updItem->bind_param("ii", $sender_id, $item_id);
    $updItem->execute();
    $updItem->close();

    // ── Decline other pending requests for same item ──
    $dec = $conn->prepare("UPDATE item_requests SET status = 'declined' WHERE item_id = ? AND request_id != ? AND status = 'pending'");
    $dec->bind_param("ii", $item_id, $request_id);
    $dec->execute();
    $dec->close();

    // ── Update owner score (+10 for sharing) ──────────
    updateUserScore($conn, $user_id);

    // ── Notify sender ─────────────────────────────────
    createNotification(
        $conn, $sender_id,
        'item_request_accepted',
        '🎉 Item Request Accepted!',
        "{$owner_username} accepted your request for \"{$item_name}\". Go pick it up!",
        "/neighbourly/item.php?id={$item_id}"
    );

    $conn->close();
    echo json_encode(['success' => true, 'message' => 'Item request accepted! The item has been marked as shared.']);

} else {
    // ── Notify sender ─────────────────────────────────
    createNotification(
        $conn, $sender_id,
        'item_request_declined',
        '😔 Item Request Declined',
        "{$owner_username} declined your request for \"{$item_name}\".",
        "/neighbourly/explore.php"
    );

    $conn->close();
    echo json_encode(['success' => true, 'message' => 'Item request declined.']);
}
