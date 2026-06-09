<?php
session_start();
include "connection.php";

// Fetch 6 most recent available items for the homepage
$itemsStmt = $conn->prepare("
    SELECT id, name, images, category, location, `condition`, shared_on
    FROM items
    WHERE status = 'Available'
    ORDER BY shared_on DESC
    LIMIT 6
");
$itemsStmt->execute();
$recentItems = $itemsStmt->get_result();
$itemsStmt->close();

// Fetch site stats
$totalItems = $conn->query("SELECT COUNT(*) FROM items")->fetch_row()[0];
$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$totalShared = $conn->query("SELECT COUNT(*) FROM items WHERE status != 'Available'")->fetch_row()[0];

// Fetch categories for the filter pills
$catResult = $conn->query("SELECT name FROM category ORDER BY name ASC");
$categories = [];
while ($c = $catResult->fetch_assoc()) {
    $categories[] = $c['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neighbourly — Share &amp; Connect</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ══ HERO ═══════════════════════════════════════════ -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-badge">
            <i class="fa-solid fa-leaf"></i> Community Sharing Platform
        </div>
        <h1 class="hero-title">
            Share &amp; Make<br>
            <span class="hero-highlight">a Change</span>
        </h1>
        <p class="hero-sub">
            Got unused items lying around? Share them with a neighbour,
            reduce waste and spread some joy — all for free.
        </p>
        <div class="hero-actions">
            <a href="./explore.php" class="btn-primary-hero">
                <i class="fa-solid fa-compass"></i> Explore Items
            </a>
            <a href="./post.php" class="btn-secondary-hero">
                <i class="fa-solid fa-plus"></i> Share Something
            </a>
        </div>
        <!-- Location pill -->
        <div class="location-pill" id="location-pill">
            <i class="fa-solid fa-location-dot"></i>
            <span id="location-text">Detecting your location…</span>
        </div>
    </div>

    <div class="hero-visual">
        <!-- Floating stat cards -->
        <div class="stat-card stat-card-1">
            <i class="fa-solid fa-box-open"></i>
            <div>
                <strong><?= number_format($totalItems) ?>+</strong>
                <span>Items Listed</span>
            </div>
        </div>
        <div class="stat-card stat-card-2">
            <i class="fa-solid fa-people-group"></i>
            <div>
                <strong><?= number_format($totalUsers) ?>+</strong>
                <span>Neighbours</span>
            </div>
        </div>
        <div class="stat-card stat-card-3">
            <i class="fa-solid fa-handshake"></i>
            <div>
                <strong><?= number_format($totalShared) ?>+</strong>
                <span>Items Shared</span>
            </div>
        </div>

        <!-- Central illustration -->
        <div class="hero-illustration">
            <svg viewBox="0 0 260 260" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Background circle -->
                <circle cx="130" cy="130" r="120" fill="#D8F3DC" opacity="0.5"/>
                <circle cx="130" cy="130" r="90"  fill="#B7E4C7" opacity="0.4"/>
                <!-- House body -->
                <rect x="72" y="128" width="116" height="82" rx="6" fill="#52B788"/>
                <!-- Roof -->
                <polygon points="130,60 202,132 58,132" fill="#2D6A4F"/>
                <!-- Door -->
                <rect x="110" y="158" width="40" height="52" rx="20" fill="#1B4332"/>
                <!-- Heart -->
                <path d="M130 128 C130 128 108 114 108 100 C108 90 118 84 130 94 C142 84 152 90 152 100 C152 114 130 128 130 128Z" fill="#D8F3DC"/>
                <!-- Windows -->
                <rect x="80"  y="140" width="24" height="20" rx="4" fill="#D8F3DC" opacity="0.85"/>
                <rect x="156" y="140" width="24" height="20" rx="4" fill="#D8F3DC" opacity="0.85"/>
                <!-- Ground -->
                <rect x="40" y="210" width="180" height="8" rx="4" fill="#40916C" opacity="0.4"/>
                <!-- Trees -->
                <rect x="44" y="178" width="8" height="34" rx="3" fill="#40916C"/>
                <circle cx="48" cy="168" r="18" fill="#52B788"/>
                <rect x="208" y="182" width="8" height="30" rx="3" fill="#40916C"/>
                <circle cx="212" cy="172" r="16" fill="#52B788"/>
            </svg>
        </div>
    </div>
</section>

<!-- ══ HOW IT WORKS ════════════════════════════════════ -->
<section class="how-section">
    <div class="section-inner">
        <p class="section-label">How it works</p>
        <h2 class="section-title">Three simple steps</h2>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-icon" style="background:#D8F3DC; color:#2D6A4F;">
                    <i class="fa-solid fa-camera"></i>
                </div>
                <div class="step-number">01</div>
                <h3>List your item</h3>
                <p>Take a photo, add a description and location. It takes less than 2 minutes.</p>
            </div>
            <div class="step-card">
                <div class="step-icon" style="background:#fef3e8; color:#F4A261;">
                    <i class="fa-solid fa-envelope-open-text"></i>
                </div>
                <div class="step-number">02</div>
                <h3>Get a request</h3>
                <p>A neighbour spots your item and sends a request. Accept or decline — you're in control.</p>
            </div>
            <div class="step-card">
                <div class="step-icon" style="background:#e8f5e9; color:#2D6A4F;">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div class="step-number">03</div>
                <h3>Share the joy</h3>
                <p>Arrange a handover, make a neighbour happy, and do your bit for the planet.</p>
            </div>
        </div>
    </div>
</section>

<!-- ══ RECENT ITEMS ════════════════════════════════════ -->
<section class="items-section">
    <div class="section-inner">
        <div class="items-header">
            <div>
                <p class="section-label">Browse</p>
                <h2 class="section-title">Recently shared</h2>
            </div>
            <a href="./explore.php" class="see-all-link">
                See all items <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <!-- Category pills -->
        <?php if (!empty($categories)): ?>
        <div class="category-pills">
            <button class="pill active" data-cat="all">All</button>
            <?php foreach ($categories as $cat): ?>
            <button class="pill" data-cat="<?= htmlspecialchars($cat) ?>">
                <?= htmlspecialchars($cat) ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Items grid -->
        <div class="items-grid" id="items-grid">
            <?php if ($recentItems->num_rows > 0):
                while ($item = $recentItems->fetch_assoc()):
                    $images   = json_decode($item['images'], true);
                    $imgSrc   = (!empty($images) && is_array($images)) ? './' . htmlspecialchars($images[0]) : './assets/images/logo.png';
                    $condClass = strtolower(str_replace(' ', '-', $item['condition']));
            ?>
            <div class="item-card" data-category="<?= htmlspecialchars($item['category']) ?>">
                <div class="item-card-img">
                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                    <span class="item-card-cond cond-<?= $condClass ?>">
                        <?= htmlspecialchars($item['condition']) ?>
                    </span>
                </div>
                <div class="item-card-body">
                    <span class="item-card-cat"><?= htmlspecialchars($item['category']) ?></span>
                    <h3 class="item-card-name"><?= htmlspecialchars($item['name']) ?></h3>
                    <div class="item-card-meta">
                        <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($item['location']) ?></span>
                        <span><i class="fa-regular fa-clock"></i>
                            <?= date('d M Y', strtotime($item['shared_on'])) ?>
                        </span>
                    </div>
                    <a href="./item.php?id=<?= (int)$item['id'] ?>" class="item-card-btn">
                        View Item <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endwhile; else: ?>
            <div class="no-items-msg">
                <i class="fa-solid fa-box-open"></i>
                <p>No items listed yet. <a href="./post.php">Be the first to share!</a></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ══ CTA BANNER ══════════════════════════════════════ -->
<section class="cta-banner">
    <div class="cta-inner">
        <h2>Ready to share something?</h2>
        <p>It only takes 2 minutes to list an item and make someone's day.</p>
        <a href="<?= isset($_SESSION['id']) ? './post.php' : './login.php' ?>" class="btn-cta-banner">
            <i class="fa-solid fa-plus"></i>
            <?= isset($_SESSION['id']) ? 'Share an Item Now' : 'Get Started Free' ?>
        </a>
    </div>
</section>

<?php require './includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Location detection ────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            pos => {
                const { latitude: lat, longitude: lon } = pos.coords;
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.address) {
                            const city  = data.address.city || data.address.town || data.address.village || '';
                            const state = data.address.state || '';
                            const loc   = `${city}, ${state}`;
                            document.getElementById('location-text').textContent = loc;

                            // Save to session via AJAX
                            fetch('save_location.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'user_location=' + encodeURIComponent(loc)
                            });
                        } else {
                            document.getElementById('location-text').textContent = 'Location unavailable';
                        }
                    })
                    .catch(() => {
                        document.getElementById('location-text').textContent = 'Location unavailable';
                    });
            },
            () => {
                document.getElementById('location-text').textContent = 'Location access denied';
            }
        );
    } else {
        document.getElementById('location-text').textContent = 'Geolocation not supported';
    }
});

// ── Category pill filter ──────────────────────────────
document.querySelectorAll('.pill').forEach(pill => {
    pill.addEventListener('click', function () {
        document.querySelectorAll('.pill').forEach(p => p.classList.remove('active'));
        this.classList.add('active');

        const cat   = this.dataset.cat;
        const cards = document.querySelectorAll('.item-card');

        cards.forEach(card => {
            const match = cat === 'all' || card.dataset.category === cat;
            card.style.display = match ? '' : 'none';
        });
    });
});
</script>
<?php $conn->close(); ?>
</body>
</html>