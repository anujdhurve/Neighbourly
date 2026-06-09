<?php
session_start();
include "connection.php";

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['id'];
$item_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id === 0) {
    header('Location: itemShared.php');
    exit();
}

// ── Verify ownership ──────────────────────────────────
$stmt = $conn->prepare("SELECT id, images FROM items WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $item_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: itemShared.php');
    exit();
}

$item = $result->fetch_assoc();
$stmt->close();

// ── Delete related records first (FK constraints) ─────
// Delete message requests for this item
$conn->prepare("DELETE FROM message_requests WHERE item_id = ?")->bind_param("i", $item_id);
$conn->prepare("DELETE FROM message_requests WHERE item_id = ?")->execute();

$delMR = $conn->prepare("DELETE FROM message_requests WHERE item_id = ?");
$delMR->bind_param("i", $item_id);
$delMR->execute();
$delMR->close();

// Delete item requests for this item
$delIR = $conn->prepare("DELETE FROM item_requests WHERE item_id = ?");
$delIR->bind_param("i", $item_id);
$delIR->execute();
$delIR->close();

// ── Delete the item ───────────────────────────────────
$delItem = $conn->prepare("DELETE FROM items WHERE id = ? AND user_id = ?");
$delItem->bind_param("ii", $item_id, $user_id);
$delItem->execute();
$delItem->close();

// ── Delete uploaded image files ───────────────────────
$images = json_decode($item['images'], true) ?? [];
foreach ($images as $imgPath) {
    $fullPath = __DIR__ . '/' . ltrim($imgPath, './');
    if (file_exists($fullPath) && str_starts_with(realpath($fullPath), realpath(__DIR__ . '/uploads/'))) {
        unlink($fullPath);
    }
}

$conn->close();

// ── Redirect with success message ─────────────────────
header('Location: itemShared.php?deleted=1');
exit();
