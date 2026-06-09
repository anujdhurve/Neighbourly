<?php
session_start();
include "connection.php";

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

$userId   = (int)$_SESSION['id'];
$errors   = [];
$success  = '';

// ── Fetch user info ───────────────────────────────────
$uStmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$uStmt->bind_param("i", $userId);
$uStmt->execute();
$user = $uStmt->get_result()->fetch_assoc();
$uStmt->close();

// ── Rate limit: 5 submissions per hour ───────────────
require_once __DIR__ . '/includes/rate_limit.php';

// ── Handle POST ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    rateLimit('feedback', 5, 3600);

    $formType = trim($_POST['form_type'] ?? ''); // 'feedback' or 'ticket'
    $subject  = trim($_POST['subject']   ?? '');
    $message  = trim($_POST['message']   ?? '');

    if (!in_array($formType, ['feedback', 'ticket'])) $errors[] = 'Invalid form type.';
    if (empty($subject) || mb_strlen($subject) > 255)  $errors[] = 'Subject is required (max 255 chars).';
    if (empty($message) || mb_strlen($message) > 3000) $errors[] = 'Message is required (max 3000 chars).';

    if ($formType === 'feedback') {
        $type   = trim($_POST['feedback_type'] ?? 'other');
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : null;

        if (!in_array($type, ['compliment', 'suggestion', 'other'])) $errors[] = 'Invalid feedback type.';
        if ($rating !== null && ($rating < 1 || $rating > 5))        $errors[] = 'Invalid rating.';

        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO feedback (user_id, type, subject, message, rating) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $userId, $type, $subject, $message, $rating);
            if ($stmt->execute()) {
                $success  = 'feedback';
                rateLimitClear('feedback');
            } else {
                $errors[] = 'Failed to submit feedback. Please try again.';
            }
            $stmt->close();
        }

    } elseif ($formType === 'ticket') {
        $category = trim($_POST['ticket_category'] ?? 'other');
        $priority = trim($_POST['priority']        ?? 'medium');

        if (!in_array($category, ['bug', 'functionality', 'account', 'other'])) $errors[] = 'Invalid category.';
        if (!in_array($priority, ['low', 'medium', 'high']))                    $errors[] = 'Invalid priority.';

        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO support_tickets (user_id, category, subject, message, priority) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $userId, $category, $subject, $message, $priority);
            if ($stmt->execute()) {
                $ticketId = $stmt->insert_id;
                $success  = 'ticket';
                rateLimitClear('feedback');
            } else {
                $errors[] = 'Failed to submit ticket. Please try again.';
            }
            $stmt->close();
        }
    }
}

// ── Fetch user's own tickets ──────────────────────────
$myTickets = $conn->prepare("
    SELECT id, category, subject, status, priority, admin_reply, created_at
    FROM support_tickets
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
");
$myTickets->bind_param("i", $userId);
$myTickets->execute();
$tickets = $myTickets->get_result();
$myTickets->close();

// ── Fetch user's own feedback ─────────────────────────
$myFeedback = $conn->prepare("
    SELECT id, type, subject, rating, status, created_at
    FROM feedback
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$myFeedback->bind_param("i", $userId);
$myFeedback->execute();
$feedbacks = $myFeedback->get_result();
$myFeedback->close();

// $conn stays open — navbar.php needs it
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback & Support — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/feedback.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Page header ────────────────────────────────────── -->
<div class="fb-header">
    <div class="fb-header-inner">
        <h1><i class="fa-solid fa-comments"></i> Feedback &amp; Support</h1>
        <p>Share your thoughts or report an issue — we read everything.</p>
    </div>
</div>

<div class="fb-page">

    <!-- ── Tab switcher ──────────────────────────────── -->
    <div class="fb-tabs">
        <button class="fb-tab active" id="tab-feedback" type="button">
            <i class="fa-solid fa-star"></i> Share Feedback
        </button>
        <button class="fb-tab" id="tab-ticket" type="button">
            <i class="fa-solid fa-bug"></i> Report an Issue
        </button>
        <button class="fb-tab" id="tab-history" type="button">
            <i class="fa-solid fa-clock-rotate-left"></i> My Submissions
        </button>
        <div class="fb-tab-slider"></div>
    </div>

    <!-- ── Alerts ────────────────────────────────────── -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><strong>Please fix:</strong>
            <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($success === 'feedback'): ?>
    <div class="alert alert-success" id="success-alert">
        <i class="fa-solid fa-circle-check"></i>
        <div>
            <strong>Thank you for your feedback! 🎉</strong><br>
            <span>We appreciate you taking the time. Your feedback has been submitted for review.</span>
        </div>
    </div>
    <?php elseif ($success === 'ticket'): ?>
    <div class="alert alert-success" id="success-alert">
        <i class="fa-solid fa-circle-check"></i>
        <div>
            <strong>Support ticket submitted!</strong><br>
            <span>We'll look into this and get back to you. You can track it in "My Submissions".</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══ FEEDBACK FORM ══════════════════════════════ -->
    <div class="fb-panel" id="panel-feedback">
        <div class="fb-card">
            <h2 class="fb-card-title">
                <i class="fa-solid fa-heart"></i> Share your feedback
            </h2>
            <p class="fb-card-sub">
                Love something? Have a suggestion? We'd love to hear it.
                Approved feedback may appear on our public testimonials page.
            </p>

            <form method="POST" action="feedback.php" novalidate>
                <input type="hidden" name="form_type" value="feedback">

                <!-- Star rating -->
                <div class="field-group">
                    <label>How would you rate Neighbourly?</label>
                    <div class="star-rating" id="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="rating" id="star<?= $i ?>"
                               value="<?= $i ?>"
                               <?= (isset($_POST['rating']) && (int)$_POST['rating'] === $i) ? 'checked' : '' ?>>
                        <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">
                            <i class="fa-solid fa-star"></i>
                        </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Feedback type -->
                <div class="field-group">
                    <label>Type of feedback</label>
                    <div class="type-pills">
                        <?php
                        $fbTypes = [
                            'compliment' => ['fa-heart',      'Compliment'],
                            'suggestion' => ['fa-lightbulb',  'Suggestion'],
                            'other'      => ['fa-ellipsis',   'Other'],
                        ];
                        foreach ($fbTypes as $val => [$icon, $label]):
                            $checked = (($_POST['feedback_type'] ?? 'compliment') === $val) ? 'checked' : '';
                        ?>
                        <label class="type-pill">
                            <input type="radio" name="feedback_type" value="<?= $val ?>" <?= $checked ?>>
                            <span><i class="fa-solid <?= $icon ?>"></i> <?= $label ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Subject -->
                <div class="field-group">
                    <label for="fb-subject">Subject</label>
                    <input type="text" id="fb-subject" name="subject"
                           placeholder="e.g. Love the new explore page!"
                           value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>"
                           maxlength="255" required>
                </div>

                <!-- Message -->
                <div class="field-group">
                    <label for="fb-message">Your message</label>
                    <textarea id="fb-message" name="message" rows="5"
                              placeholder="Tell us what you think…"
                              maxlength="3000" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    <span class="char-counter" id="fb-counter">0 / 3000</span>
                </div>

                <div class="fb-form-footer">
                    <p class="privacy-note">
                        <i class="fa-solid fa-shield-halved"></i>
                        Submitted as <strong><?= htmlspecialchars($user['username']) ?></strong>.
                        Feedback is reviewed before appearing publicly.
                    </p>
                    <button type="submit" class="fb-submit-btn">
                        <i class="fa-solid fa-paper-plane"></i> Submit Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══ SUPPORT TICKET FORM ════════════════════════ -->
    <div class="fb-panel hidden" id="panel-ticket">
        <div class="fb-card">
            <h2 class="fb-card-title">
                <i class="fa-solid fa-bug"></i> Report an issue
            </h2>
            <p class="fb-card-sub">
                Found a bug or something not working as expected?
                Tickets go directly to our team and are never shown publicly.
            </p>

            <form method="POST" action="feedback.php" novalidate>
                <input type="hidden" name="form_type" value="ticket">

                <!-- Category + Priority -->
                <div class="field-row-2">
                    <div class="field-group">
                        <label for="ticket-cat">Category</label>
                        <select id="ticket-cat" name="ticket_category">
                            <?php
                            $cats = [
                                'bug'           => '🐛 Bug / Error',
                                'functionality' => '⚙️ Feature not working',
                                'account'       => '👤 Account issue',
                                'other'         => '📋 Other',
                            ];
                            foreach ($cats as $val => $label):
                                $sel = (($_POST['ticket_category'] ?? 'bug') === $val) ? 'selected' : '';
                            ?>
                            <option value="<?= $val ?>" <?= $sel ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="ticket-priority">Priority</label>
                        <select id="ticket-priority" name="priority">
                            <?php
                            $priorities = ['low' => '🟢 Low', 'medium' => '🟡 Medium', 'high' => '🔴 High'];
                            foreach ($priorities as $val => $label):
                                $sel = (($_POST['priority'] ?? 'medium') === $val) ? 'selected' : '';
                            ?>
                            <option value="<?= $val ?>" <?= $sel ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Subject -->
                <div class="field-group">
                    <label for="ticket-subject">Subject</label>
                    <input type="text" id="ticket-subject" name="subject"
                           placeholder="e.g. Image upload fails on mobile"
                           value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>"
                           maxlength="255" required>
                </div>

                <!-- Description -->
                <div class="field-group">
                    <label for="ticket-message">
                        Describe the issue
                        <span class="field-hint-inline">— include steps to reproduce if possible</span>
                    </label>
                    <textarea id="ticket-message" name="message" rows="6"
                              placeholder="1. Go to...&#10;2. Click on...&#10;3. See error..."
                              maxlength="3000" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    <span class="char-counter" id="ticket-counter">0 / 3000</span>
                </div>

                <div class="fb-form-footer">
                    <p class="privacy-note">
                        <i class="fa-solid fa-lock"></i>
                        Tickets are private — only our team can see them.
                        Submitted as <strong><?= htmlspecialchars($user['username']) ?></strong>.
                    </p>
                    <button type="submit" class="fb-submit-btn fb-submit-btn-ticket">
                        <i class="fa-solid fa-paper-plane"></i> Submit Ticket
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══ SUBMISSION HISTORY ═════════════════════════ -->
    <div class="fb-panel hidden" id="panel-history">

        <!-- Support tickets -->
        <div class="fb-card">
            <h2 class="fb-card-title">
                <i class="fa-solid fa-ticket"></i> My Support Tickets
            </h2>
            <?php if ($tickets->num_rows > 0): ?>
            <div class="history-list">
                <?php while ($t = $tickets->fetch_assoc()):
                    $statusColors = [
                        'open'        => ['bg' => '#fef3e8', 'color' => '#b55a1a'],
                        'in_progress' => ['bg' => '#e8f0fe', 'color' => '#1a56b0'],
                        'resolved'    => ['bg' => '#D8F3DC', 'color' => '#1B4332'],
                        'closed'      => ['bg' => '#f0f0f0', 'color' => '#555'],
                    ];
                    $sc = $statusColors[$t['status']] ?? $statusColors['open'];
                    $prColors = ['low' => '#52B788', 'medium' => '#F4A261', 'high' => '#e07070'];
                ?>
                <div class="history-item">
                    <div class="history-item-top">
                        <div class="history-meta">
                            <span class="history-badge"
                                  style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>">
                                <?= ucfirst(str_replace('_', ' ', $t['status'])) ?>
                            </span>
                            <span class="history-badge"
                                  style="background:#f4faf6;color:<?= $prColors[$t['priority']] ?>">
                                <?= ucfirst($t['priority']) ?> priority
                            </span>
                            <span class="history-cat"><?= ucfirst($t['category']) ?></span>
                        </div>
                        <span class="history-date">
                            <?= date('d M Y', strtotime($t['created_at'])) ?>
                        </span>
                    </div>
                    <h3 class="history-subject"><?= htmlspecialchars($t['subject']) ?></h3>
                    <?php if (!empty($t['admin_reply'])): ?>
                    <div class="admin-reply">
                        <i class="fa-solid fa-reply"></i>
                        <div>
                            <strong>Team reply:</strong>
                            <p><?= htmlspecialchars($t['admin_reply']) ?></p>
                            <?php if ($t['replied_at']): ?>
                            <span class="reply-date"><?= date('d M Y, h:i A', strtotime($t['replied_at'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="history-empty">
                <i class="fa-solid fa-ticket"></i>
                <p>No support tickets yet.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Feedback submissions -->
        <div class="fb-card" style="margin-top:1.25rem;">
            <h2 class="fb-card-title">
                <i class="fa-solid fa-star"></i> My Feedback
            </h2>
            <?php if ($feedbacks->num_rows > 0): ?>
            <div class="history-list">
                <?php while ($f = $feedbacks->fetch_assoc()):
                    $fStatusColors = [
                        'pending'  => ['bg' => '#fef3e8', 'color' => '#b55a1a'],
                        'approved' => ['bg' => '#D8F3DC', 'color' => '#1B4332'],
                        'rejected' => ['bg' => '#fee2e2', 'color' => '#991b1b'],
                    ];
                    $fsc = $fStatusColors[$f['status']] ?? $fStatusColors['pending'];
                ?>
                <div class="history-item">
                    <div class="history-item-top">
                        <div class="history-meta">
                            <span class="history-badge"
                                  style="background:<?= $fsc['bg'] ?>;color:<?= $fsc['color'] ?>">
                                <?= ucfirst($f['status']) ?>
                            </span>
                            <span class="history-cat"><?= ucfirst($f['type']) ?></span>
                            <?php if ($f['rating']): ?>
                            <span class="star-display">
                                <?= str_repeat('⭐', (int)$f['rating']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <span class="history-date">
                            <?= date('d M Y', strtotime($f['created_at'])) ?>
                        </span>
                    </div>
                    <h3 class="history-subject"><?= htmlspecialchars($f['subject']) ?></h3>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="history-empty">
                <i class="fa-solid fa-star"></i>
                <p>No feedback submitted yet.</p>
            </div>
            <?php endif; ?>
        </div>

    </div>

</div><!-- /fb-page -->

<?php require './includes/footer.php'; ?>

<script>
// ── Tab switching ─────────────────────────────────────
const tabs = {
    'tab-feedback': 'panel-feedback',
    'tab-ticket':   'panel-ticket',
    'tab-history':  'panel-history',
};

const slider = document.querySelector('.fb-tab-slider');
const tabBtns = document.querySelectorAll('.fb-tab');

function activateTab(tabId) {
    tabBtns.forEach((btn, i) => {
        const isActive = btn.id === tabId;
        btn.classList.toggle('active', isActive);
        if (isActive) {
            slider.style.transform = `translateX(${i * 100}%)`;
            slider.style.width = btn.offsetWidth + 'px';
        }
    });
    Object.entries(tabs).forEach(([tid, panelId]) => {
        document.getElementById(panelId).classList.toggle('hidden', tid !== tabId);
    });
}

tabBtns.forEach(btn => btn.addEventListener('click', () => activateTab(btn.id)));

// Init slider position
window.addEventListener('load', () => activateTab('tab-feedback'));

// ── Star rating interaction ───────────────────────────
const starLabels = document.querySelectorAll('.star-rating label');
starLabels.forEach((label, i) => {
    label.addEventListener('mouseenter', () => {
        starLabels.forEach((l, j) => {
            l.style.color = j >= i ? '#F4A261' : '';
        });
    });
});
document.querySelector('.star-rating')?.addEventListener('mouseleave', () => {
    starLabels.forEach(l => l.style.color = '');
});

// ── Character counters ────────────────────────────────
function initCounter(textareaId, counterId) {
    const ta  = document.getElementById(textareaId);
    const ctr = document.getElementById(counterId);
    if (!ta || !ctr) return;
    const update = () => {
        const len = ta.value.length;
        ctr.textContent = `${len} / 3000`;
        ctr.style.color = len > 2700 ? '#e74c3c' : '';
    };
    ta.addEventListener('input', update);
    update();
}

initCounter('fb-message',     'fb-counter');
initCounter('ticket-message', 'ticket-counter');

// ── Auto-switch to correct tab if form was submitted ──
<?php if ($success === 'ticket' || (isset($_POST['form_type']) && $_POST['form_type'] === 'ticket' && !empty($errors))): ?>
window.addEventListener('load', () => activateTab('tab-ticket'));
<?php elseif ($success === 'feedback'): ?>
window.addEventListener('load', () => activateTab('tab-feedback'));
<?php endif; ?>

// ── Auto-hide success alert ───────────────────────────
const successAlert = document.getElementById('success-alert');
if (successAlert) {
    setTimeout(() => {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => successAlert.remove(), 500);
    }, 5000);
}
</script>
</body>
</html>