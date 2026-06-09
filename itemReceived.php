<?php
// ── itemReceived.php — FIXED VERSION ────────────
session_start();
include("connection.php");

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['id'];

$stmt = $conn->prepare("
    SELECT DISTINCT
        i.id, i.name, i.images, i.category, i.shared_on, i.status, i.location, i.`condition`,
        u.username AS shared_by, u.id AS owner_id
    FROM items i
    JOIN users u ON i.user_id = u.id
    WHERE i.shared_to_id = ?

    UNION

    SELECT DISTINCT
        i.id, i.name, i.images, i.category, i.shared_on, i.status, i.location, i.`condition`,
        u.username AS shared_by, u.id AS owner_id
    FROM items i
    JOIN users u ON i.user_id = u.id
    JOIN item_requests ir
        ON ir.item_id = i.id
        AND ir.sender_id = ?
        AND ir.status = 'accepted'

    ORDER BY shared_on DESC
");

$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// FETCH ALL IMMEDIATELY TO FREE THE CONNECTION
$received_items = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
// Connection is now free for navbar.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Items Received — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/itemShared.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<div class="items-header">
    <div class="items-header-inner">
        <div>
            <h1><i class="fa-solid fa-gift"></i> Items Received</h1>
            <p>Items your neighbours have generously shared with you.</p>
        </div>
        <a href="./explore.php" class="new-item-btn">
            <i class="fa-solid fa-compass"></i> Explore More
        </a>
    </div>
</div>

<div class="items-page">

    <aside class="items-sidebar">
        <a href="./itemShared.php"   class="sidebar-tab">
            <i class="fa-solid fa-box-open"></i> Items Shared
        </a>
        <a href="./itemReceived.php" class="sidebar-tab active">
            <i class="fa-solid fa-gift"></i> Items Received
        </a>
        <a href="./profile.php"      class="sidebar-tab">
            <i class="fa-solid fa-user"></i> My Profile
        </a>
        <a href="./chatlist.php"     class="sidebar-tab">
            <i class="fa-solid fa-message"></i> My Chats
        </a>
    </aside>

    <div class="items-main">
      <?php if (count($received_items) > 0): ?>

        <div class="items-list">
            <?php foreach ($received_items as $row):
                $images     = json_decode($row['images'], true);
                $firstImage = (!empty($images) && is_array($images))
                              ? './' . htmlspecialchars($images[0])
                              : './assets/images/logo.png';
                $condClass  = strtolower(str_replace(' ', '-', $row['condition']));
            ?>
            <div class="item-row">
                <div class="item-row-img">
                    <img src="<?= $firstImage ?>"
                         alt="<?= htmlspecialchars($row['name']) ?>"
                         loading="lazy">
                </div>
                <div class="item-row-info">
                    <div class="item-row-top">
                        <span class="item-row-cat"><?= htmlspecialchars($row['category']) ?></span>
                        <span class="received-badge">
                            <i class="fa-solid fa-circle-check"></i> Received
                        </span>
                        <span class="cond-pill cond-<?= $condClass ?>">
                            <?= htmlspecialchars($row['condition']) ?>
                        </span>
                    </div>
                    <h3 class="item-row-name"><?= htmlspecialchars($row['name']) ?></h3>
                    <div class="item-row-meta">
                        <span>
                            <i class="fa-solid fa-user"></i>
                            From
                            <a href="./user.php?id=<?= (int)$row['owner_id'] ?>"
                               style="color:#2D6A4F;font-weight:600;text-decoration:none;">
                                <?= htmlspecialchars($row['shared_by']) ?>
                            </a>
                        </span>
                        <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['location']) ?></span>
                        <span><i class="fa-regular fa-clock"></i> <?= date('d M Y', strtotime($row['shared_on'])) ?></span>
                    </div>
                </div>
                <div class="item-row-actions">
                    <a href="./item.php?id=<?= (int)$row['id'] ?>" class="item-row-btn">
                        View <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-gift"></i></div>
            <h3>No items received yet</h3>
            <p>Browse items near you and send a request to get started.</p>
            <a href="./explore.php" class="new-item-btn" style="margin-top:1rem;">
                <i class="fa-solid fa-compass"></i> Explore Items
            </a>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require './includes/footer.php'; ?>
</body>
</html>