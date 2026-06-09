<?php
// ── connection.php ────────────────────────────────────
// Load environment variables
require_once __DIR__ . '/env.php';

$conn = new mysqli(
    env('DB_HOST',     'localhost'),
    env('DB_USERNAME', 'root'),
    env('DB_PASSWORD', ''),
    env('DB_NAME',     'neighbourly')
);

if ($conn->connect_error) {
    // Don't expose DB error details to users in production
    error_log("DB connection failed: " . $conn->connect_error);
    http_response_code(500);
    die("Service temporarily unavailable. Please try again later.");
}

// Set charset to utf8mb4
$conn->set_charset('utf8mb4');
