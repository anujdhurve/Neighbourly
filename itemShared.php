<?php
// ── itemShared.php — FINAL FIXED VERSION ─────────────
session_start();
include("connection.php");

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}



// $user_id = (int)$_SESSION['id'];

// // ── Fetch all items posted by this user ───────────────
// // Shows ALL items regardless of status so user can manage them
// $stmt = $conn->prepare("
//     SELECT
//         i.id,
//         i.name,
//         i.images,
//         i.category,
//         i.shared_on,
//         i.status,
//         i.location,
//         i.`condition`,
//         i.shared_to_id,
//         u.username AS shared_to_username
//     FROM items i
//     LEFT JOIN users u ON i.shared_to_id = u.id
//     WHERE i.user_id = ?
//     ORDER BY i.shared_on DESC
// ");
// $stmt->bind_param("i", $user_id);
// $stmt->execute();
// if (!$stmt->execute()) {
//     die("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
// }
// $result = $stmt->get_result();

// // Temporary Debug: Check if any rows came back at all
// if ($result->num_rows === 0) {
//     echo "Query successful, but 0 rows found for User ID: " . $user_id;
// }
// $result = $stmt->get_result();
// $stmt->close();
// NOTE: Do NOT close $conn here — navbar.php needs it


$user_id = (int)$_SESSION['id'];

$stmt = $conn->prepare("
    SELECT i.id, i.name, i.images, i.category, i.shared_on, i.status, i.location, i.`condition`, i.shared_to_id, u.username AS shared_to_username
    FROM items i
    LEFT JOIN users u ON i.shared_to_id = u.id
    WHERE i.user_id = ?
    ORDER BY i.shared_on DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC); // Fetch all rows into an array immediately

$stmt->close(); 
// The connection is now free for navbar.php to use!
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Items Shared — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/itemShared.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Page header ────────────────────────────────────── -->
<div class="items-header">
    <div class="items-header-inner">
        <div>
            <h1><i class="fa-solid fa-box-open"></i> Items Shared</h1>
            <p>All the items you've listed on Neighbourly.</p>
        </div>
        <a href="./post.php" class="new-item-btn">
            <i class="fa-solid fa-plus"></i> Share New Item
        </a>
    </div>
</div>

<!-- ── Flash messages ────────────────────────────────── -->
<?php if (isset($_GET['posted'])): ?>
<div class="flash-msg flash-success">
    <i class="fa-solid fa-circle-check"></i>
    Your item has been listed successfully! It's now live on Neighbourly. 🎉
</div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
<div class="flash-msg flash-success">
    <i class="fa-solid fa-circle-check"></i>
    Item deleted successfully.
</div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
<div class="flash-msg flash-success">
    <i class="fa-solid fa-circle-check"></i>
    Item updated successfully!
</div>
<?php endif; ?>

<!-- ── Page layout ───────────────────────────────────── -->
<div class="items-page">

    <aside class="items-sidebar">
        <a href="./itemShared.php"   class="sidebar-tab active">
            <i class="fa-solid fa-box-open"></i> Items Shared
        </a>
        <a href="./itemReceived.php" class="sidebar-tab">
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
        
        <?php if (count($items) > 0): ?>
        <div class="items-list">
            
            <?php foreach ($items as $row):
                $images     = json_decode($row['images'], true);
                $firstImage = (!empty($images) && is_array($images))
                              ? './' . htmlspecialchars($images[0])
                              : './assets/images/logo.png';
                $statusClass = strtolower(str_replace(' ', '-', $row['status']));
                $condClass   = strtolower(str_replace(' ', '-', $row['condition']));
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
                        <span class="status-badge status-<?= $statusClass ?>">
                            <?= htmlspecialchars($row['status']) ?>
                        </span>
                        <span class="cond-pill cond-<?= $condClass ?>">
                            <?= htmlspecialchars($row['condition']) ?>
                        </span>
                    </div>
                    <h3 class="item-row-name"><?= htmlspecialchars($row['name']) ?></h3>
                    <div class="item-row-meta">
                        <span>
                            <i class="fa-solid fa-location-dot"></i>
                            <?= htmlspecialchars($row['location']) ?>
                        </span>
                        <span>
                            <i class="fa-regular fa-clock"></i>
                            <?= date('d M Y', strtotime($row['shared_on'])) ?>
                        </span>
                        <?php if (!empty($row['shared_to_username'])): ?>
                        <span>
                            <i class="fa-solid fa-handshake"></i>
                            Shared to
                            <a href="./user.php?id=<?= (int)$row['shared_to_id'] ?>"
                               style="color:#2D6A4F;font-weight:600;text-decoration:none;">
                                <?= htmlspecialchars($row['shared_to_username']) ?>
                            </a>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="item-row-actions">
                    <a href="./item.php?id=<?= (int)$row['id'] ?>"
                       class="item-row-btn"
                       title="View item">
                        View <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <?php if ($row['status'] === 'Available'): ?>
                    <a href="./edit_item.php?id=<?= (int)$row['id'] ?>"
                       class="item-row-btn item-row-btn-edit"
                       title="Edit item">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    <?php endif; ?>
                    <a href="./delete_item.php?id=<?= (int)$row['id'] ?>"
                       class="item-row-btn item-row-btn-delete"
                       title="Delete item"
                       onclick="return confirm('Delete \'<?= htmlspecialchars(addslashes($row['name'])) ?>\'? This cannot be undone.')">
                        <i class="fa-solid fa-trash"></i>
                    </a>
                </div>
            </div>
            
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-box-open"></i></div>
            <h3>No items shared yet</h3>
            <p>Share your first item and make a neighbour's day!</p>
            <a href="./post.php" class="new-item-btn" style="margin-top:1rem;">
                <i class="fa-solid fa-plus"></i> Share an Item
            </a>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require './includes/footer.php'; ?>
</body>
</html>