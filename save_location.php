<?php
// ── save_location.php ─────────────────────────────────
session_start();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit();
}

// Auth — only logged-in users should save a location
if (!isset($_SESSION['id'])) {
    http_response_code(401);
    exit();
}

$location = isset($_POST['user_location']) ? trim($_POST['user_location']) : '';

// ── Validate ──────────────────────────────────────────
// Must be non-empty and not absurdly long
if ($location === '' || mb_strlen($location) > 200) {
    http_response_code(400);
    echo 'Invalid location';
    exit();
}

// Strip any HTML/script tags — location should be plain text
$location = strip_tags($location);

// Basic sanity — should contain at least one letter
if (!preg_match('/[a-zA-Z]/', $location)) {
    http_response_code(400);
    echo 'Invalid location';
    exit();
}

// ── Store in session ──────────────────────────────────
$_SESSION['user_location'] = $location;
$_SESSION['sorted']        = false;

echo 'Location stored successfully';
