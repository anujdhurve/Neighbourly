<?php
session_start();
include "connection.php";

// Validate item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: explore.php');
    exit();
}

$item_id = (int)$_GET['id'];

// Fetch item
$stmt = $conn->prepare("SELECT * FROM items WHERE id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: explore.php');
    exit();
}

$item   = $result->fetch_assoc();
$stmt->close();

$userid = (int)$item['user_id'];

// Fetch owner
$stmt2 = $conn->prepare("SELECT id, username, photo, address, city, state, phone_number FROM users WHERE id = ?");
$stmt2->bind_param("i", $userid);
$stmt2->execute();
$user = $stmt2->get_result()->fetch_assoc();
$stmt2->close();

// Fetch similar items (same category, exclude current)
$stmt3 = $conn->prepare("SELECT id, name, images, category, location, `condition`, shared_on FROM items WHERE category = ? AND id != ? AND status = 'Available' LIMIT 4");
$stmt3->bind_param("si", $item['category'], $item_id);
$stmt3->execute();
$similar = $stmt3->get_result();
$stmt3->close();

//$conn->close();

// Decode images
$images   = json_decode($item['images'], true);
$images   = (!empty($images) && is_array($images)) ? $images : [];
$isOwner  = isset($_SESSION['id']) && $_SESSION['id'] === $userid;
$loggedIn = isset($_SESSION['id']);

// Condition badge color
$condColors = [
    'New'     => ['bg' => '#D8F3DC', 'color' => '#1B4332'],
    'Good'    => ['bg' => '#fef3e8', 'color' => '#b55a1a'],
    'Bad'     => ['bg' => '#fde8e8', 'color' => '#b91c1c'],
    'Too Bad' => ['bg' => '#fee2e2', 'color' => '#991b1b'],
];
$condStyle = $condColors[$item['condition']] ?? ['bg' => '#f0f0f0', 'color' => '#555'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($item['name']) ?> — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/item.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Breadcrumb ─────────────────────────────────────── -->
<div class="breadcrumb-bar">
    <div class="breadcrumb-inner">
        <a href="./explore.php"><i class="fa-solid fa-compass"></i> Explore</a>
        <i class="fa-solid fa-chevron-right sep"></i>
        <a href="./explore.php?category-box=<?= urlencode($item['category']) ?>">
            <?= htmlspecialchars($item['category']) ?>
        </a>
        <i class="fa-solid fa-chevron-right sep"></i>
        <span><?= htmlspecialchars($item['name']) ?></span>
    </div>
</div>

<!-- ══ MAIN CONTENT ══════════════════════════════════ -->
<div class="item-page">

    <!-- ── Left: image gallery ───────────────────────── -->
    <div class="gallery-col">

        <!-- Main image -->
        <div class="main-img-wrap">
            <?php if (!empty($images)): ?>
            <img src="./<?= htmlspecialchars($images[0]) ?>"
                 alt="<?= htmlspecialchars($item['name']) ?>"
                 class="main-img" id="main-img">
            <?php else: ?>
            <div class="img-placeholder">
                <i class="fa-solid fa-image"></i>
                <span>No image available</span>
            </div>
            <?php endif; ?>

            <!-- Condition badge -->
            <span class="cond-badge"
                  style="background:<?= $condStyle['bg'] ?>;color:<?= $condStyle['color'] ?>">
                <?= htmlspecialchars($item['condition']) ?>
            </span>

            <!-- Status badge -->
            <?php if ($item['status'] !== 'Available'): ?>
            <span class="status-badge">
                <?= htmlspecialchars($item['status']) ?>
            </span>
            <?php endif; ?>
        </div>

        <!-- Thumbnails -->
        <?php if (count($images) > 1): ?>
        <div class="thumb-row">
            <?php foreach ($images as $i => $img): ?>
            <div class="thumb <?= $i === 0 ? 'active' : '' ?>"
                 onclick="switchImg(this, '<?= htmlspecialchars('./'. $img) ?>')">
                <img src="./<?= htmlspecialchars($img) ?>" alt="Thumbnail <?= $i+1 ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ── Centre: item details ──────────────────────── -->
    <div class="detail-col">

        <span class="item-cat-label">
            <a href="./explore.php?category-box=<?= urlencode($item['category']) ?>">
                <?= htmlspecialchars($item['category']) ?>
            </a>
        </span>

        <h1 class="item-title"><?= htmlspecialchars($item['name']) ?></h1>

        <!-- Meta row -->
        <div class="item-meta-row">
            <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($item['location']) ?></span>
            <span><i class="fa-regular fa-clock"></i> <?= date('d M Y', strtotime($item['shared_on'])) ?></span>
        </div>

        <div class="detail-divider"></div>

        <!-- About -->
        <div class="about-section">
            <h2 class="section-heading">About this item</h2>
            <div class="about-text">
                <?= nl2br(htmlspecialchars(strip_tags($item['description'] ?? ''))) ?>
            </div>
        </div>

        <div class="detail-divider"></div>

        <!-- Action buttons — only show if logged in and not owner -->
        <?php if (!$loggedIn): ?>
        <div class="login-prompt">
            <i class="fa-solid fa-lock"></i>
            <span>Please <a href="./login.php">log in</a> to request this item.</span>
        </div>

        <?php elseif ($isOwner): ?>
        <div class="owner-notice">
            <i class="fa-solid fa-circle-check"></i>
            <span>This is your listing.</span>
        </div>

        <?php else: ?>
        <div class="action-buttons">
            <button class="action-btn action-btn-primary" id="msg-req-btn">
                <i class="fa-solid fa-envelope"></i> Message Request
            </button>
            <button class="action-btn action-btn-secondary" id="item-req-btn">
                <i class="fa-solid fa-box-open"></i> Item Request
            </button>
        </div>
        <div class="req-feedback" id="req-feedback"></div>
        <?php endif; ?>

    </div>

    <!-- ── Right: owner card ─────────────────────────── -->
    <div class="owner-col">
        <div class="owner-card">
            <p class="owner-card-label">Shared by</p>

            <div class="owner-avatar-wrap">
                <?php if (!empty($user['photo'])): ?>
                <img src="<?= htmlspecialchars($user['photo']) ?>"
                     alt="<?= htmlspecialchars($user['username'] ?? '') ?>"
                     class="owner-avatar-img">
                <?php else: ?>
                <div class="owner-avatar-initial">
                    <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
                </div>
                <?php endif; ?>
            </div>

            <p class="owner-name"><?= htmlspecialchars($user['username'] ?? 'Unknown') ?></p>

            <?php
            $locationParts = array_filter([
                $user['address'] ?? '',
                $user['city']    ?? '',
                $user['state']   ?? '',
            ]);
            if (!empty($locationParts)):
            ?>
            <p class="owner-location">
                <i class="fa-solid fa-location-dot"></i>
                <?= htmlspecialchars(implode(', ', $locationParts)) ?>
            </p>
            <?php endif; ?>

            <?php if (!empty($user['phone_number']) && ($loggedIn && !$isOwner)): ?>
            <p class="owner-phone">
                <i class="fa-solid fa-phone"></i>
                <?= htmlspecialchars($user['phone_number']) ?>
            </p>
            <?php endif; ?>

            <?php if ($loggedIn && !$isOwner): ?>
            <button class="view-profile-btn" id="view-user-btn">
                <i class="fa-solid fa-user"></i> View Profile
            </button>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /item-page -->

<!-- ══ SIMILAR ITEMS ═════════════════════════════════ -->
<?php if ($similar->num_rows > 0): ?>
<section class="similar-section">
    <div class="similar-inner">
        <div class="similar-header">
            <h2 class="similar-title">Similar items</h2>
            <a href="./explore.php?category-box=<?= urlencode($item['category']) ?>" class="see-all-link">
                See all <?= htmlspecialchars($item['category']) ?> <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
        <div class="similar-grid">
            <?php while ($row = $similar->fetch_assoc()):
                $simImages = json_decode($row['images'], true);
                $simImg    = (!empty($simImages) && is_array($simImages))
                             ? './' . htmlspecialchars($simImages[0])
                             : './assets/images/logo.png';
                $simCond   = strtolower(str_replace(' ', '-', $row['condition']));
            ?>
            <div class="sim-card">
                <div class="sim-img-wrap">
                    <img src="<?= $simImg ?>"
                         alt="<?= htmlspecialchars($row['name']) ?>"
                         loading="lazy">
                    <span class="cond-badge-sm cond-<?= $simCond ?>">
                        <?= htmlspecialchars($row['condition']) ?>
                    </span>
                </div>
                <div class="sim-body">
                    <span class="sim-cat"><?= htmlspecialchars($row['category']) ?></span>
                    <h3 class="sim-name"><?= htmlspecialchars($row['name']) ?></h3>
                    <div class="sim-meta">
                        <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['location']) ?>
                    </div>
                    <a href="./item.php?id=<?= (int)$row['id'] ?>" class="sim-btn">
                        View <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require './includes/footer.php'; ?>

<script>
// ── Image thumbnail switcher ──────────────────────────
function switchImg(thumb, src) {
    document.getElementById('main-img').src = src;
    document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
}

<?php if ($loggedIn && !$isOwner): ?>
const ITEM_ID      = <?= $item_id ?>;
const RECIPIENT_ID = <?= $userid ?>;
const ITEM_NAME    = <?= json_encode($item['name']) ?>;

function setFeedback(msg, isError = false) {
    const el = document.getElementById('req-feedback');
    el.textContent = msg;
    el.className   = 'req-feedback ' + (isError ? 'req-error' : 'req-success');
}

function disableBtn(id) {
    const btn = document.getElementById(id);
    if (btn) { btn.disabled = true; btn.style.opacity = '0.6'; }
}

// Message request
document.getElementById('msg-req-btn').addEventListener('click', function () {
    disableBtn('msg-req-btn');
    fetch('includes/send_message_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            item_id: ITEM_ID,
            recipient_id: RECIPIENT_ID,
            message: `Hi, I'm interested in your item: ${ITEM_NAME}.`
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            setFeedback('✓ Message request sent! The owner will be notified.');
        } else {
            setFeedback('Error: ' + (data.message || 'Could not send request.'), true);
            document.getElementById('msg-req-btn').disabled = false;
            document.getElementById('msg-req-btn').style.opacity = '1';
        }
    })
    .catch(() => setFeedback('Network error. Please try again.', true));
});

// Item request
document.getElementById('item-req-btn').addEventListener('click', function () {
    disableBtn('item-req-btn');
    fetch('includes/send_item_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ item_id: ITEM_ID, recipient_id: RECIPIENT_ID })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            setFeedback('✓ Item request sent! The owner will review it.');
        } else {
            setFeedback('Error: ' + (data.message || 'Could not send request.'), true);
            document.getElementById('item-req-btn').disabled = false;
            document.getElementById('item-req-btn').style.opacity = '1';
        }
    })
    .catch(() => setFeedback('Network error. Please try again.', true));
});

// View profile
document.getElementById('view-user-btn').addEventListener('click', function () {
    fetch('includes/check_request_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ item_id: ITEM_ID, recipient_id: RECIPIENT_ID })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.href = './user.php?id=' + RECIPIENT_ID;
        } else {
            setFeedback('Your request has not been accepted yet.', true);
        }
    })
    .catch(() => setFeedback('Network error. Please try again.', true));
});
<?php endif; ?>
</script>
<?php $conn->close(); ?>
</body>
</html>
