<?php
// ── includes/delete_category.php ─────────────────────
session_start();

if (!isset($_SESSION['id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../login.php');
    exit();
}

$category_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($category_id <= 0) {
    header('Location: ../admin.php');
    exit();
}

require_once __DIR__ . '/../connection.php';

// ── Fetch category name first ─────────────────────────
$stmt = $conn->prepare("SELECT name FROM category WHERE id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows === 0) {
    // Category doesn't exist — just redirect
    header('Location: ../admin.php');
    exit();
}

$category     = $result->fetch_assoc();
$category_name = $category['name'];

// ── Delete items in this category first ───────────────
// (FK constraint: items reference category via name string, not FK)
$delItems = $conn->prepare("DELETE FROM items WHERE category = ?");
$delItems->bind_param("s", $category_name);
$delItems->execute();
$delItems->close();

// ── Delete the category ───────────────────────────────
$delCat = $conn->prepare("DELETE FROM category WHERE id = ?");
$delCat->bind_param("i", $category_id);
$delCat->execute();
$delCat->close();

$conn->close();

header('Location: ../admin.php');
exit();