<?php
session_start();
include './includes/navbar.php';
include "connection.php";

// ── User location ─────────────────────────────────────
$userLocation = isset($_SESSION['user_location']) ? trim($_SESSION['user_location']) : '';
$userCity  = '';
$userState = '';

if (!empty($userLocation)) {
    $parts     = explode(', ', $userLocation);
    $userCity  = strtolower(trim($parts[0] ?? ''));
    $userState = strtolower(trim($parts[1] ?? ''));
}

// ── Filters ───────────────────────────────────────────
$searchQuery = trim($_GET['query']         ?? '');
$category    = trim($_GET['category-box']  ?? '');
$cond        = trim($_GET['condition-box'] ?? '');
$selCategory = ($category && $category !== 'category1') ? $category : '';
$selCond     = ($cond     && $cond     !== 'category1') ? $cond     : '';

// ── Query ─────────────────────────────────────────────
$sql = "SELECT *,
            (CASE
                WHEN LOWER(location) LIKE CONCAT('%',?,'%') AND LOWER(location) LIKE CONCAT('%',?,'%') THEN 1
                WHEN LOWER(location) LIKE CONCAT('%',?,'%') THEN 2
                WHEN LOWER(location) LIKE CONCAT('%',?,'%') THEN 3
                ELSE 4
            END) AS distance_order
        FROM items WHERE status = 'Available'";

$types      = 'ssss';
$bindParams = [&$userCity, &$userState, &$userCity, &$userState];

if (!empty($searchQuery)) {
    $sql        .= " AND LOWER(name) LIKE LOWER(?)";
    $searchTerm  = '%' . $searchQuery . '%';
    $bindParams[] = &$searchTerm;
    $types       .= 's';
}
if (!empty($selCategory)) {
    $sql         .= " AND category = ?";
    $bindParams[]  = &$selCategory;
    $types        .= 's';
}
if (!empty($selCond)) {
    $sql         .= " AND `condition` = ?";  // \`condition\`
    $bindParams[]  = &$selCond;
    $types        .= 's';
}

$sql .= " ORDER BY distance_order ASC, shared_on DESC";
//tempraryly added

// echo $sql;
// exit;



$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$bindParams);
$stmt->execute();
$result     = $stmt->get_result();
$totalFound = $result->num_rows;

// ── Categories for dropdown ───────────────────────────
$catResult = $conn->query("SELECT name FROM category ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Items — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/explore.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<!-- ── Header ────────────────────────────────────────── -->
<div class="explore-header">
    <div class="explore-header-left">
        <h1>Explore Items</h1>
        <div class="location-pill" id="location-pill">
            <i class="fa-solid fa-location-dot"></i>
            <span id="location-text">Detecting location…</span>
        </div>
    </div>
    <span class="result-count">
        <?= $totalFound ?> item<?= $totalFound !== 1 ? 's' : '' ?> found
    </span>
</div>

<!-- ── Filter bar ────────────────────────────────────── -->
<div class="filter-bar">
    <form class="filter-form" action="" method="GET" id="filter-form">

        <select class="f-select" id="category-box" name="category-box">
            <option value="category1">All Categories</option>
            <?php while ($row = $catResult->fetch_assoc()):
                $sel = ($selCategory === $row['name']) ? 'selected' : ''; ?>
            <option value="<?= htmlspecialchars($row['name']) ?>" <?= $sel ?>>
                <?= htmlspecialchars($row['name']) ?>
            </option>
            <?php endwhile; ?>
        </select>

        <div class="f-search-wrap">
            <i class="fa-solid fa-magnifying-glass f-search-icon"></i>
            <input class="f-search" type="text" name="query" id="query-input"
                placeholder="Search items…"
                value="<?= htmlspecialchars($searchQuery) ?>">
            <?php if (!empty($searchQuery)): ?>
            <a href="explore.php<?= !empty($selCategory) || !empty($selCond) ? '?' . http_build_query(['category-box' => $selCategory ?: 'category1', 'condition-box' => $selCond ?: 'category1']) : '' ?>"
               class="f-clear" title="Clear search">
                <i class="fa-solid fa-xmark"></i>
            </a>
            <?php endif; ?>
        </div>

        <select class="f-select" id="condition-box" name="condition-box">
            <option value="category1">Any Condition</option>
            <?php foreach (['New','Good','Bad','Too Bad'] as $c):
                $sel = ($selCond === $c) ? 'selected' : ''; ?>
            <option value="<?= $c ?>" <?= $sel ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="f-btn">
            <i class="fa-solid fa-sliders"></i> Filter
        </button>

        <?php if (!empty($searchQuery) || !empty($selCategory) || !empty($selCond)): ?>
        <a href="explore.php" class="f-reset">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
        <?php endif; ?>

    </form>

    <!-- Active filter tags -->
    <?php if (!empty($searchQuery) || !empty($selCategory) || !empty($selCond)): ?>
    <div class="active-tags">
        <?php if (!empty($searchQuery)): ?>
        <span class="tag">
            "<?= htmlspecialchars($searchQuery) ?>"
            <a href="?<?= http_build_query(array_filter(['category-box' => $selCategory ?: null, 'condition-box' => $selCond ?: null])) ?>">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </span>
        <?php endif; ?>
        <?php if (!empty($selCategory)): ?>
        <span class="tag">
            <?= htmlspecialchars($selCategory) ?>
            <a href="?<?= http_build_query(array_filter(['query' => $searchQuery ?: null, 'condition-box' => $selCond ?: null])) ?>">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </span>
        <?php endif; ?>
        <?php if (!empty($selCond)): ?>
        <span class="tag">
            <?= htmlspecialchars($selCond) ?>
            <a href="?<?= http_build_query(array_filter(['query' => $searchQuery ?: null, 'category-box' => $selCategory ?: null])) ?>">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- ── Items grid ─────────────────────────────────────── -->
<div class="explore-body">
    <div class="items-grid">
        <?php if ($totalFound > 0):
            while ($row = $result->fetch_assoc()):
                $images    = json_decode($row['images'], true);
                $imgSrc    = (!empty($images) && is_array($images))
                             ? './' . htmlspecialchars($images[0])
                             : './assets/images/logo.png';
                $condClass = strtolower(str_replace(' ', '-', $row['condition']));
                $desc      = strip_tags($row['description'] ?? '');
                $desc      = mb_strlen($desc) > 75 ? mb_substr($desc, 0, 75) . '…' : $desc;
        ?>
        <div class="item-card">
            <div class="item-img-wrap">
                <img src="<?= $imgSrc ?>"
                     alt="<?= htmlspecialchars($row['name']) ?>"
                     loading="lazy">
                <span class="cond-badge cond-<?= $condClass ?>">
                    <?= htmlspecialchars($row['condition']) ?>
                </span>
            </div>
            <div class="item-body">
                <span class="item-cat"><?= htmlspecialchars($row['category']) ?></span>
                <h3 class="item-name"><?= htmlspecialchars($row['name']) ?></h3>
                <?php if (!empty($desc)): ?>
                <p class="item-desc"><?= htmlspecialchars($desc) ?></p>
                <?php endif; ?>
                <div class="item-divider"></div>
                <div class="item-meta">
                    <span><i class="fa-solid fa-location-dot"></i><?= htmlspecialchars($row['location']) ?></span>
                    <span><i class="fa-regular fa-clock"></i><?= date('d M Y', strtotime($row['shared_on'])) ?></span>
                </div>
                <a href="./item.php?id=<?= (int)$row['id'] ?>" class="view-btn">
                    View Item <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="no-results">
            <div class="no-results-icon"><i class="fa-solid fa-box-open"></i></div>
            <h3>No items found</h3>
            <p>Try adjusting your search or filters.</p>
            <a href="explore.php" class="f-btn" style="text-decoration:none;margin:0 auto;">
                <i class="fa-solid fa-rotate-left"></i> Reset filters
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require './includes/footer.php'; ?>

<script>
// ── Auto-submit on filter change ──────────────────────
document.getElementById('category-box').addEventListener('change', () =>
    document.getElementById('filter-form').submit());
document.getElementById('condition-box').addEventListener('change', () =>
    document.getElementById('filter-form').submit());

// ── Location ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (!navigator.geolocation) {
        document.getElementById('location-text').textContent = 'Location not supported';
        return;
    }
    navigator.geolocation.getCurrentPosition(pos => {
        const { latitude: lat, longitude: lon } = pos.coords;
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`)
            .then(r => r.json())
            .then(data => {
                if (data && data.address) {
                    const city  = data.address.city || data.address.town || data.address.village || '';
                    const state = data.address.state || '';
                    const loc   = `${city}, ${state}`;
                    document.getElementById('location-text').textContent = loc;
                    if (!sessionStorage.getItem('sorted')) {
                        fetch('save_location.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'user_location=' + encodeURIComponent(loc)
                        }).then(() => {
                            sessionStorage.setItem('sorted', 'true');
                            window.location.reload();
                        });
                    }
                } else {
                    document.getElementById('location-text').textContent = 'Location unavailable';
                }
            })
            .catch(() => {
                document.getElementById('location-text').textContent = 'Location unavailable';
            });
    }, () => {
        document.getElementById('location-text').textContent = 'Location access denied';
    });
});
</script>

<?php $stmt->close(); $conn->close(); ?>
</body>
</html>