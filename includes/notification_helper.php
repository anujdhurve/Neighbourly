<?php
// ── includes/notification_helper.php ─────────────────

function createNotification(mysqli $conn, int $userId, string $type, string $title, string $body, string $link = ''): void {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $type, $title, $body, $link);
    $stmt->execute();
    $notifId = $stmt->insert_id;
    $stmt->close();

    try {
        require_once __DIR__ . '/vendor/autoload.php';
        $pusher = new Pusher\Pusher('149d5000036ee6d6283a', 'fa142b0e381d8edff81a', '1952604', ['cluster' => 'ap2']);
        $pusher->trigger('notifications-channel', 'request-updated', [
            'recipient_id' => $userId,
            'notif_id'     => $notifId,
            'type'         => $type,
            'title'        => $title,
            'body'         => $body,
            'link'         => $link,
        ]);
    } catch (Exception $e) {
        error_log('Pusher error in createNotification: ' . $e->getMessage());
    }
}

function updateUserScore(mysqli $conn, int $userId): void {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total_listed,
               SUM(CASE WHEN status = 'Unavailable' THEN 1 ELSE 0 END) AS total_shared
        FROM items WHERE user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row         = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $totalListed = (int)($row['total_listed'] ?? 0);
    $totalShared = (int)($row['total_shared'] ?? 0);
    $score       = ($totalShared * 10) + ($totalListed * 2);

    $upd = $conn->prepare("
        INSERT INTO user_scores (user_id, total_shared, total_listed, score)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            total_shared = VALUES(total_shared),
            total_listed = VALUES(total_listed),
            score        = VALUES(score)
    ");
    $upd->bind_param("iiii", $userId, $totalShared, $totalListed, $score);
    $upd->execute();
    $upd->close();
}

function markNotificationRead(mysqli $conn, int $notifId, int $userId): void {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notifId, $userId);
    $stmt->execute();
    $stmt->close();
}

function markAllNotificationsRead(mysqli $conn, int $userId): void {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
}
