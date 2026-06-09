<?php
// ── includes/fetchData.php ────────────────────────────
// Used by jQuery UI autocomplete on the search box

header('Content-Type: application/json');

// ── Validate input ────────────────────────────────────
$searchterm = isset($_GET['term']) ? trim($_GET['term']) : '';

if ($searchterm === '' || mb_strlen($searchterm) > 100) {
    echo json_encode([]);
    exit();
}

// ── Use shared connection instead of hardcoded creds ──
require_once __DIR__ . '/../connection.php';

$pattern  = '%' . $searchterm . '%';
$results  = [];

$stmt = $conn->prepare("
    SELECT id, name
    FROM items
    WHERE name LIKE ? AND status = 'Available'
    ORDER BY name ASC
    LIMIT 10
");

if ($stmt) {
    $stmt->bind_param('s', $pattern);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $results[] = [
            'id'    => (int)$row['id'],
            'value' => $row['name'],
            'label' => $row['name'],
        ];
    }
    $stmt->close();
}

$conn->close();
echo json_encode($results);
