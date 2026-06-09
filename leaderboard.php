<?php
session_start();
include 'connection.php';

$currentUserId = isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0;

// ── Fetch leaderboard ─────────────────────────────────
$leaders = $conn->query("
    SELECT u.id, u.username, u.photo, u.city, u.state,
           COALESCE(us.total_shared,0) AS total_shared,
           COALESCE(us.total_listed,0) AS total_listed,
           COALESCE(us.score,0)        AS score
    FROM users u
    LEFT JOIN user_scores us ON us.user_id = u.id
    WHERE COALESCE(us.total_listed,0) > 0
    ORDER BY score DESC, total_shared DESC
    LIMIT 50
");

// ── My rank ───────────────────────────────────────────
$myRank = null; $myScore = null;
if ($currentUserId) {
    $myStmt = $conn->prepare("
        SELECT us.score, us.total_shared, us.total_listed,
               (SELECT COUNT(*)+1 FROM user_scores us2 WHERE us2.score > us.score) AS rank
        FROM user_scores us WHERE us.user_id = ?
    ");
    $myStmt->bind_param("i", $currentUserId);
    $myStmt->execute();
    $myData = $myStmt->get_result()->fetch_assoc();
    $myStmt->close();
    if ($myData) { $myRank = (int)$myData['rank']; $myScore = $myData; }
}

// ── Global stats ──────────────────────────────────────
$totalUsers  = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$totalShared = $conn->query("SELECT COUNT(*) FROM items WHERE status='Unavailable'")->fetch_row()[0];
$totalItems  = $conn->query("SELECT COUNT(*) FROM items")->fetch_row()[0];
// NOTE: Don't close conn — navbar needs it

$rows = [];
while ($row = $leaders->fetch_assoc()) $rows[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/leaderboard.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<div class="lb-hero">
    <div class="lb-hero-inner">
        <span class="lb-eyebrow">🏆 Community Rankings</span>
        <h1>Leaderboard</h1>
        <p>Recognising the most generous neighbours in our community.</p>
        <div class="lb-hero-stats">
            <div class="lb-hero-stat"><strong><?= number_format($totalUsers) ?></strong><span>Neighbours</span></div>
            <div class="lb-hero-stat"><strong><?= number_format($totalItems) ?></strong><span>Items Listed</span></div>
            <div class="lb-hero-stat"><strong><?= number_format($totalShared) ?></strong><span>Items Shared</span></div>
        </div>
    </div>
</div>

<div class="lb-page">

    <!-- My rank card -->
    <?php if ($currentUserId && $myScore): ?>
    <div class="my-rank-card">
        <div class="my-rank-left">
            <div class="my-rank-badge">#<?= $myRank ?></div>
            <div>
                <p class="my-rank-label">Your current rank</p>
                <p class="my-rank-score"><?= number_format($myScore['score']) ?> points</p>
            </div>
        </div>
        <div class="my-rank-stats">
            <div class="my-rank-stat"><strong><?= (int)$myScore['total_listed'] ?></strong><span>Listed</span></div>
            <div class="my-rank-stat"><strong><?= (int)$myScore['total_shared'] ?></strong><span>Shared</span></div>
        </div>
        <a href="./post.php" class="my-rank-cta"><i class="fa-solid fa-plus"></i> Share More</a>
    </div>
    <?php elseif ($currentUserId): ?>
    <div class="my-rank-card my-rank-empty">
        <i class="fa-solid fa-box-open"></i>
        <div>
            <p class="my-rank-label">You're not on the leaderboard yet!</p>
            <p class="my-rank-score">Share your first item to get started.</p>
        </div>
        <a href="./post.php" class="my-rank-cta"><i class="fa-solid fa-plus"></i> Share an Item</a>
    </div>
    <?php endif; ?>

    <!-- Scoring guide -->
    <div class="scoring-guide">
        <h3><i class="fa-solid fa-star"></i> How scoring works</h3>
        <div class="scoring-pills">
            <span class="scoring-pill"><i class="fa-solid fa-handshake"></i> +10 pts per item successfully shared</span>
            <span class="scoring-pill"><i class="fa-solid fa-box-open"></i> +2 pts per item listed</span>
        </div>
    </div>

    <!-- Podium (top 3) -->
    <?php if (count($rows) >= 3): ?>
    <div class="podium">
        <!-- 2nd -->
        <div class="podium-slot podium-2">
            <div class="podium-avatar">
                <?php if (!empty($rows[1]['photo'])): ?><img src="<?= htmlspecialchars($rows[1]['photo']) ?>" alt="">
                <?php else: ?><span><?= strtoupper(substr($rows[1]['username'],0,1)) ?></span><?php endif; ?>
                <div class="podium-medal">🥈</div>
            </div>
            <p class="podium-name"><?= htmlspecialchars($rows[1]['username']) ?></p>
            <p class="podium-score"><?= number_format($rows[1]['score']) ?> pts</p>
            <p class="podium-shared"><?= (int)$rows[1]['total_shared'] ?> shared</p>
            <div class="podium-bar pb-2"></div>
        </div>
        <!-- 1st -->
        <div class="podium-slot podium-1">
            <div class="podium-crown">👑</div>
            <div class="podium-avatar podium-avatar-lg">
                <?php if (!empty($rows[0]['photo'])): ?><img src="<?= htmlspecialchars($rows[0]['photo']) ?>" alt="">
                <?php else: ?><span><?= strtoupper(substr($rows[0]['username'],0,1)) ?></span><?php endif; ?>
                <div class="podium-medal">🥇</div>
            </div>
            <p class="podium-name"><?= htmlspecialchars($rows[0]['username']) ?></p>
            <p class="podium-score"><?= number_format($rows[0]['score']) ?> pts</p>
            <p class="podium-shared"><?= (int)$rows[0]['total_shared'] ?> shared</p>
            <div class="podium-bar pb-1"></div>
        </div>
        <!-- 3rd -->
        <div class="podium-slot podium-3">
            <div class="podium-avatar">
                <?php if (!empty($rows[2]['photo'])): ?><img src="<?= htmlspecialchars($rows[2]['photo']) ?>" alt="">
                <?php else: ?><span><?= strtoupper(substr($rows[2]['username'],0,1)) ?></span><?php endif; ?>
                <div class="podium-medal">🥉</div>
            </div>
            <p class="podium-name"><?= htmlspecialchars($rows[2]['username']) ?></p>
            <p class="podium-score"><?= number_format($rows[2]['score']) ?> pts</p>
            <p class="podium-shared"><?= (int)$rows[2]['total_shared'] ?> shared</p>
            <div class="podium-bar pb-3"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Full table -->
    <?php if (!empty($rows)): ?>
    <div class="lb-table-wrap">
        <table class="lb-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Neighbour</th>
                    <th>Location</th>
                    <th><i class="fa-solid fa-box-open"></i> Listed</th>
                    <th><i class="fa-solid fa-handshake"></i> Shared</th>
                    <th><i class="fa-solid fa-star"></i> Score</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $i => $row):
                $rank     = $i + 1;
                $isMe     = ($currentUserId === (int)$row['id']);
                $rankIcon = match($rank) { 1=>'🥇', 2=>'🥈', 3=>'🥉', default=>"#{$rank}" };
                $location = implode(', ', array_filter([$row['city']??'', $row['state']??'']));
            ?>
            <tr class="lb-row <?= $isMe ? 'lb-row-me' : '' ?>">
                <td class="lb-rank"><?= $rankIcon ?></td>
                <td class="lb-user">
                    <a href="./user.php?id=<?= (int)$row['id'] ?>" class="lb-user-link">
                        <div class="lb-avatar">
                            <?php if (!empty($row['photo'])): ?>
                            <img src="<?= htmlspecialchars($row['photo']) ?>" alt="">
                            <?php else: ?>
                            <span><?= strtoupper(substr($row['username'],0,1)) ?></span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="lb-username"><?= htmlspecialchars($row['username']) ?></span>
                            <?php if ($isMe): ?><span class="lb-you-badge">You</span><?php endif; ?>
                        </div>
                    </a>
                </td>
                <td class="lb-location"><?= !empty($location) ? '<i class="fa-solid fa-location-dot"></i> '.htmlspecialchars($location) : '—' ?></td>
                <td class="lb-num"><?= number_format($row['total_listed']) ?></td>
                <td class="lb-num lb-shared"><?= number_format($row['total_shared']) ?></td>
                <td class="lb-score"><span class="lb-score-pill">⭐ <?= number_format($row['score']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="lb-empty">
        <i class="fa-solid fa-trophy"></i>
        <h3>No rankings yet</h3>
        <p>Be the first to share an item and claim the top spot!</p>
        <a href="./post.php" class="lb-empty-btn"><i class="fa-solid fa-plus"></i> Share an Item</a>
    </div>
    <?php endif; ?>

</div>

<?php require './includes/footer.php'; ?>
</body>
</html>
