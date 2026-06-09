<?php
// ── chatlist.php — FINAL FIXED VERSION ───────────────
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

// ── Load connection FIRST — navbar needs it ───────────
include 'connection.php';

$userId = (int)$_SESSION['id'];

// ── Fetch conversations ───────────────────────────────
// Simpler, reliable query - finds all users this person has chatted with
$stmt = $conn->prepare("
    SELECT
        u.id,
        u.username,
        u.photo,
        MAX(m.timestamp) AS last_message_time,

        SUM(
            CASE
                WHEN m.receiver_id = ? AND m.seen = 0
                THEN 1
                ELSE 0
            END
        ) AS unread_count,

        (
            SELECT m2.message
            FROM messages m2
            WHERE
                (m2.sender_id = ? AND m2.receiver_id = u.id)
                OR
                (m2.sender_id = u.id AND m2.receiver_id = ?)
            ORDER BY m2.timestamp DESC
            LIMIT 1
        ) AS last_message

    FROM messages m

    JOIN users u
        ON u.id =
        CASE
            WHEN m.sender_id = ? THEN m.receiver_id
            ELSE m.sender_id
        END

    WHERE
        m.sender_id = ?
        OR m.receiver_id = ?

    GROUP BY u.id, u.username, u.photo

    ORDER BY last_message_time DESC
");

$stmt->bind_param(
    "iiiiii",
    $userId,
    $userId,
    $userId,
    $userId,
    $userId,
    $userId
);

$stmt->execute();
$result = $stmt->get_result();

$conversations = [];

while ($row = $result->fetch_assoc()) {
    $conversations[] = $row;
}

$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chats — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/chatlist.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<div class="chatlist-header">
    <div class="chatlist-header-inner">
        <h1><i class="fa-solid fa-message"></i> My Chats</h1>
        <p>Your conversations with neighbours.</p>
    </div>
</div>

<div class="chatlist-page">
    <div class="chatlist-wrap">

        <?php if (!empty($conversations)): ?>
       
        <div class="chat-list">
            <?php foreach ($conversations as $row):
                $initial = strtoupper(substr($row['username'], 0, 1));
                $unread  = (int)$row['unread_count'];
                $lastMsg = $row['last_message'] ?? '';
                $lastMsg = mb_strlen($lastMsg) > 55 ? mb_substr($lastMsg, 0, 55) . '…' : $lastMsg;
                $timeAgo = $row['last_message_time'];

                // Smart time label
                $msgDate = new DateTime($timeAgo);
                $now     = new DateTime();
                $diff    = $now->diff($msgDate);

                if ($diff->days === 0)     $timeLabel = date('h:i A', strtotime($timeAgo));
                elseif ($diff->days === 1) $timeLabel = 'Yesterday';
                elseif ($diff->days < 7)  $timeLabel = date('l', strtotime($timeAgo));
                else                      $timeLabel = date('d M', strtotime($timeAgo));
            ?>
            <a href="chat.php?user_id=<?= (int)$row['id'] ?>"
               class="chat-item <?= $unread > 0 ? 'chat-item-unread' : '' ?>">



                <div class="chat-avatar">
                    <?php if (!empty($row['photo'])): ?>
                    <img src="<?= htmlspecialchars($row['photo']) ?>"
                         alt="<?= htmlspecialchars($row['username']) ?>">
                    <?php else: ?>
                    <span><?= $initial ?></span>
                    <?php endif; ?>
                    <?php if ($unread > 0): ?>
                    <div class="online-dot"></div>
                    <?php endif; ?>
                </div>

                <div class="chat-info">
                    <div class="chat-top-row">
                        <span class="chat-username"><?= htmlspecialchars($row['username']) ?></span>
                        <span class="chat-time"><?= htmlspecialchars($timeLabel) ?></span>
                    </div>
                    <div class="chat-bottom-row">
                        <span class="chat-preview"><?= htmlspecialchars($lastMsg) ?></span>
                        <?php if ($unread > 0): ?>
                        <span class="unread-badge"><?= $unread ?></span>
                        <?php endif; ?>
                    </div>
                </div>

            </a>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-comments"></i></div>
            <h3>No conversations yet</h3>
            <p>When you request or receive an item, a chat will appear here.</p>
            <a href="./explore.php" class="explore-link">
                <i class="fa-solid fa-compass"></i> Explore Items
            </a>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php require './includes/footer.php'; ?>

</body>
</html>