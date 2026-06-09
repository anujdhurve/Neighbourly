<?php
session_start();
include "connection.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: explore.php');
    exit();
}

$user_id = (int)$_GET['id'];

// Fetch user
$stmt = $conn->prepare("SELECT id, username, first_name, last_name, photo, address, city, state, email, phone_number FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: explore.php');
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Fetch available items by user
$stmt2 = $conn->prepare("SELECT id, name, images, category, location, `condition`, shared_on FROM items WHERE user_id = ? AND status = 'Available' ORDER BY shared_on DESC");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$items = $stmt2->get_result();
$stmt2->close();

// Fetch item count stats
$statsStmt = $conn->prepare("SELECT COUNT(*) AS total, SUM(status='Available') AS available FROM items WHERE user_id = ?");
$statsStmt->bind_param("i", $user_id);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

//$conn->close();

$isOwnProfile = isset($_SESSION['id']) && (int)$_SESSION['id'] === $user_id;
$loggedIn     = isset($_SESSION['id']);
$fullName     = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['username']) ?> — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/user.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Profile hero ───────────────────────────────────── -->
<div class="user-hero">
    <div class="user-hero-inner">

        <!-- Avatar -->
        <div class="user-avatar-wrap">
            <?php if (!empty($user['photo'])): ?>
            <img src="<?= htmlspecialchars($user['photo']) ?>"
                 alt="<?= htmlspecialchars($user['username']) ?>"
                 class="user-avatar-img">
            <?php else: ?>
            <div class="user-avatar-initial">
                <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="user-hero-info">
            <?php if (!empty($fullName)): ?>
            <h1 class="user-fullname"><?= htmlspecialchars($fullName) ?></h1>
            <p class="user-handle">@<?= htmlspecialchars($user['username']) ?></p>
            <?php else: ?>
            <h1 class="user-fullname">@<?= htmlspecialchars($user['username']) ?></h1>
            <?php endif; ?>

            <!-- Location -->
            <?php
            $locationParts = array_filter([
                $user['address'] ?? '',
                $user['city']    ?? '',
                $user['state']   ?? '',
            ]);
            if (!empty($locationParts)):
            ?>
            <p class="user-location">
                <i class="fa-solid fa-location-dot"></i>
                <?= htmlspecialchars(implode(', ', $locationParts)) ?>
            </p>
            <?php endif; ?>

            <!-- Stats row -->
            <div class="user-stats">
                <div class="user-stat">
                    <strong><?= (int)($stats['total'] ?? 0) ?></strong>
                    <span>Listed</span>
                </div>
                <div class="user-stat">
                    <strong><?= (int)($stats['available'] ?? 0) ?></strong>
                    <span>Available</span>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="user-hero-actions">
            <?php if ($isOwnProfile): ?>
            <a href="./profile.php" class="hero-btn hero-btn-primary">
                <i class="fa-solid fa-pen"></i> Edit Profile
            </a>
            <?php elseif ($loggedIn): ?>
            <a href="./chat.php?user_id=<?= $user_id ?>" class="hero-btn hero-btn-primary">
                <i class="fa-solid fa-message"></i> Message
            </a>
            <?php else: ?>
            <a href="./login.php" class="hero-btn hero-btn-primary">
                <i class="fa-solid fa-right-to-bracket"></i> Login to Message
            </a>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ── Items by user ──────────────────────────────────── -->
<div class="user-page">
    <h2 class="user-items-title">
        Items shared by <span><?= htmlspecialchars($user['username']) ?></span>
    </h2>

    <?php if ($items->num_rows > 0): ?>
    <div class="user-items-grid">
        <?php while ($row = $items->fetch_assoc()):
            $imgs      = json_decode($row['images'], true);
            $imgSrc    = (!empty($imgs) && is_array($imgs)) ? './' . htmlspecialchars($imgs[0]) : './assets/images/logo.png';
            $condClass = strtolower(str_replace(' ', '-', $row['condition']));
        ?>
        <div class="user-item-card">
            <div class="user-item-img">
                <img src="<?= $imgSrc ?>"
                     alt="<?= htmlspecialchars($row['name']) ?>"
                     loading="lazy">
                <span class="cond-badge cond-<?= $condClass ?>">
                    <?= htmlspecialchars($row['condition']) ?>
                </span>
            </div>
            <div class="user-item-body">
                <span class="user-item-cat"><?= htmlspecialchars($row['category']) ?></span>
                <h3 class="user-item-name"><?= htmlspecialchars($row['name']) ?></h3>
                <div class="user-item-meta">
                    <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['location']) ?></span>
                    <span><i class="fa-regular fa-clock"></i> <?= date('d M Y', strtotime($row['shared_on'])) ?></span>
                </div>
                <a href="./item.php?id=<?= (int)$row['id'] ?>" class="user-item-btn">
                    View Item <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>
    <div class="user-empty">
        <i class="fa-solid fa-box-open"></i>
        <p><?= htmlspecialchars($user['username']) ?> hasn't shared any items yet.</p>
    </div>
    <?php endif; ?>
</div>

<?php require './includes/footer.php'; ?>
<?php $conn->close(); ?>
</body>
</html>