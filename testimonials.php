<?php
include "connection.php";

// ── Fetch approved public feedback ───────────────────
$stmt = $conn->prepare("
    SELECT f.subject, f.message, f.rating, f.type, f.created_at,
           u.username, u.photo
    FROM feedback f
    JOIN users u ON f.user_id = u.id
    WHERE f.status = 'approved' AND f.is_public = 1
    ORDER BY f.created_at DESC
");
$stmt->execute();
$testimonials = $stmt->get_result();
$stmt->close();

// ── Stats for hero ────────────────────────────────────
$avgRating = $conn->query("SELECT AVG(rating) FROM feedback WHERE status='approved' AND is_public=1 AND rating IS NOT NULL")->fetch_row()[0];
$totalCount = $conn->query("SELECT COUNT(*) FROM feedback WHERE status='approved' AND is_public=1")->fetch_row()[0];

//$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>What People Say — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/feedback.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php
// navbar needs session
if (session_status() === PHP_SESSION_NONE) session_start();
require './includes/navbar.php';
?>

<!-- ── Hero ───────────────────────────────────────────── -->
<div class="testimonials-hero">
    <div class="testimonials-hero-inner">
        <span class="t-eyebrow">💬 Community Voices</span>
        <h1>What our neighbours say</h1>
        <p>Real feedback from real people who've used Neighbourly to share, connect and make a difference.</p>
        <?php if ($totalCount > 0 && $avgRating): ?>
        <div class="hero-rating">
            <div class="hero-stars">
                <?php
                $avg = round((float)$avgRating * 2) / 2; // round to nearest 0.5
                for ($i = 1; $i <= 5; $i++):
                    if ($i <= floor($avg)) $icon = 'fa-star';
                    elseif ($i - 0.5 <= $avg) $icon = 'fa-star-half-stroke';
                    else $icon = 'fa-regular fa-star';
                ?>
                <i class="fa-solid <?= $icon ?>"></i>
                <?php endfor; ?>
            </div>
            <strong><?= number_format((float)$avgRating, 1) ?></strong>
            <span>from <?= (int)$totalCount ?> review<?= $totalCount > 1 ? 's' : '' ?></span>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── Testimonials grid ──────────────────────────────── -->
<div class="testimonials-page">

    <?php if ($testimonials->num_rows > 0): ?>
    <div class="testimonials-grid">
        <?php while ($t = $testimonials->fetch_assoc()):
            $initial = strtoupper(substr($t['username'], 0, 1));
            $typeIcon = match($t['type']) {
                'compliment' => 'fa-heart',
                'suggestion' => 'fa-lightbulb',
                default      => 'fa-comment',
            };
        ?>
        <div class="testimonial-card">
            <!-- Stars -->
            <?php if ($t['rating']): ?>
            <div class="t-stars">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-solid fa-star <?= $i <= $t['rating'] ? 'filled' : 'empty' ?>"></i>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

            <!-- Quote -->
            <div class="t-quote">
                <i class="fa-solid fa-quote-left t-quote-icon"></i>
                <h3 class="t-subject"><?= htmlspecialchars($t['subject']) ?></h3>
                <p class="t-message"><?= htmlspecialchars($t['message']) ?></p>
            </div>

            <!-- Author -->
            <div class="t-author">
                <?php if (!empty($t['photo'])): ?>
                <img src="<?= htmlspecialchars($t['photo']) ?>"
                     alt="<?= htmlspecialchars($t['username']) ?>"
                     class="t-avatar-img">
                <?php else: ?>
                <div class="t-avatar-initial"><?= $initial ?></div>
                <?php endif; ?>
                <div>
                    <strong><?= htmlspecialchars($t['username']) ?></strong>
                    <span><?= date('M Y', strtotime($t['created_at'])) ?></span>
                </div>
                <div class="t-type-badge">
                    <i class="fa-solid <?= $typeIcon ?>"></i>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>
    <div class="testimonials-empty">
        <div class="empty-icon"><i class="fa-solid fa-comments"></i></div>
        <h3>No testimonials yet</h3>
        <p>Be the first to share your experience with Neighbourly!</p>
    </div>
    <?php endif; ?>

    <!-- CTA -->
    <div class="testimonials-cta">
        <?php if (isset($_SESSION['id'])): ?>
        <a href="./feedback.php" class="t-cta-btn">
            <i class="fa-solid fa-star"></i> Share Your Experience
        </a>
        <?php else: ?>
        <a href="./login.php" class="t-cta-btn">
            <i class="fa-solid fa-right-to-bracket"></i> Login to Share Feedback
        </a>
        <?php endif; ?>
    </div>

</div>

<?php require './includes/footer.php'; ?>
<?php $conn->close(); ?>
</body>
</html>
