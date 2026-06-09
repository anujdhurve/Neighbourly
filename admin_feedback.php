<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

include "connection.php";
//require_once __DIR__ . '/includes/rate_limit.php';

$adminId = (int)$_SESSION['id'];
$success = '';
$error   = '';

// ── CSRF ──────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ── Handle actions ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = trim($_POST['action'] ?? '');

        // ── Feedback actions ───────────────────────────
        if ($action === 'approve_feedback') {
            $id = (int)$_POST['id'];
            $conn->prepare("UPDATE feedback SET status='approved', is_public=1 WHERE id=?")->bind_param("i",$id) && true;
            $stmt = $conn->prepare("UPDATE feedback SET status='approved', is_public=1 WHERE id=?");
            $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
            $success = 'Feedback approved and made public.';

        } elseif ($action === 'reject_feedback') {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE feedback SET status='rejected', is_public=0 WHERE id=?");
            $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
            $success = 'Feedback rejected.';

        } elseif ($action === 'toggle_public') {
            $id        = (int)$_POST['id'];
            $isPublic  = (int)$_POST['is_public'];
            $newPublic = $isPublic ? 0 : 1;
            $stmt = $conn->prepare("UPDATE feedback SET is_public=? WHERE id=?");
            $stmt->bind_param("ii", $newPublic, $id); $stmt->execute(); $stmt->close();
            $success = $newPublic ? 'Feedback made public.' : 'Feedback hidden from public.';

        } elseif ($action === 'delete_feedback') {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("DELETE FROM feedback WHERE id=?");
            $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
            $success = 'Feedback deleted.';

        // ── Ticket actions ─────────────────────────────
        } elseif ($action === 'update_ticket') {
            $id       = (int)$_POST['id'];
            $status   = trim($_POST['ticket_status']   ?? 'open');
            $reply    = trim($_POST['admin_reply']      ?? '');
            $priority = trim($_POST['ticket_priority'] ?? 'medium');

            if (!in_array($status,   ['open','in_progress','resolved','closed'], true)) $error = 'Invalid status.';
            if (!in_array($priority, ['low','medium','high'], true))                    $error = 'Invalid priority.';

            if (empty($error)) {
                $repliedAt = !empty($reply) ? date('Y-m-d H:i:s') : null;
                $stmt = $conn->prepare("UPDATE support_tickets SET status=?, admin_reply=?, replied_at=?, priority=? WHERE id=?");
                $stmt->bind_param("ssssi", $status, $reply, $repliedAt, $priority, $id);
                $stmt->execute(); $stmt->close();
                $success = 'Ticket updated.';
            }

        } elseif ($action === 'delete_ticket') {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("DELETE FROM support_tickets WHERE id=?");
            $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
            $success = 'Ticket deleted.';
        }
    }
}

// ── Fetch stats ───────────────────────────────────────
$pendingFeedback = $conn->query("SELECT COUNT(*) FROM feedback WHERE status='pending'")->fetch_row()[0];
$openTickets     = $conn->query("SELECT COUNT(*) FROM support_tickets WHERE status='open'")->fetch_row()[0];
$publicCount     = $conn->query("SELECT COUNT(*) FROM feedback WHERE is_public=1")->fetch_row()[0];

// ── Fetch all feedback ────────────────────────────────
$feedbackFilter = trim($_GET['fb_status'] ?? 'all');
$fbSql = "SELECT f.*, u.username FROM feedback f JOIN users u ON f.user_id=u.id";
if (in_array($feedbackFilter, ['pending','approved','rejected'])) {
    $fbSql .= " WHERE f.status = '" . $conn->real_escape_string($feedbackFilter) . "'";
}
$fbSql .= " ORDER BY f.created_at DESC";
$allFeedback = $conn->query($fbSql);

// ── Fetch all tickets ─────────────────────────────────
$ticketFilter = trim($_GET['tk_status'] ?? 'all');
$tkSql = "SELECT st.*, u.username, u.email FROM support_tickets st JOIN users u ON st.user_id=u.id";
if (in_array($ticketFilter, ['open','in_progress','resolved','closed'])) {
    $tkSql .= " WHERE st.status = '" . $conn->real_escape_string($ticketFilter) . "'";
}
$tkSql .= " ORDER BY FIELD(st.priority,'high','medium','low'), st.created_at DESC";
$allTickets = $conn->query($tkSql);

// $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Manager — Admin</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/admin.css">
    <link rel="stylesheet" href="./assets/css/feedback.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php include './includes/navbar.php'; ?>

<div class="admin-header">
    <div class="admin-header-inner">
        <div>
            <h1><i class="fa-solid fa-comments"></i> Feedback &amp; Support Manager</h1>
            <p>Review feedback, manage public testimonials and respond to tickets.</p>
        </div>
        <a href="./admin.php" class="logout-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Admin
        </a>
    </div>
</div>

<div class="admin-page">

    <!-- Alerts -->
    <?php if ($success): ?>
    <div class="alert alert-success" id="success-alert">
        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3e8;color:#F4A261;">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="stat-info">
                <strong><?= (int)$pendingFeedback ?></strong>
                <span>Pending Feedback</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#e07070;">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div class="stat-info">
                <strong><?= (int)$openTickets ?></strong>
                <span>Open Tickets</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#D8F3DC;color:#2D6A4F;">
                <i class="fa-solid fa-globe"></i>
            </div>
            <div class="stat-info">
                <strong><?= (int)$publicCount ?></strong>
                <span>Public Testimonials</span>
            </div>
        </div>
    </div>

    <!-- ══ FEEDBACK SECTION ═══════════════════════════ -->
    <section class="admin-section">
        <h2 class="admin-section-title">
            <i class="fa-solid fa-star"></i> User Feedback
        </h2>

        <!-- Filter tabs -->
        <div class="filter-tabs">
            <?php foreach (['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $val=>$label): ?>
            <a href="?fb_status=<?= $val ?>&tk_status=<?= urlencode($ticketFilter) ?>"
               class="filter-tab <?= $feedbackFilter===$val ? 'active' : '' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
            <a href="./testimonials.php" target="_blank" class="filter-tab" style="margin-left:auto;">
                <i class="fa-solid fa-external-link"></i> View Public Page
            </a>
        </div>

        <div class="admin-card">
            <?php if ($allFeedback->num_rows > 0): ?>
            <div class="fb-admin-list">
                <?php while ($f = $allFeedback->fetch_assoc()):
                    $statusStyle = match($f['status']) {
                        'approved' => 'background:#D8F3DC;color:#1B4332',
                        'rejected' => 'background:#fee2e2;color:#991b1b',
                        default    => 'background:#fef3e8;color:#b55a1a',
                    };
                ?>
                <div class="fb-admin-item">
                    <div class="fb-admin-top">
                        <div class="fb-admin-meta">
                            <span class="history-badge" style="<?= $statusStyle ?>">
                                <?= ucfirst($f['status']) ?>
                            </span>
                            <span class="history-badge" style="background:#f0faf4;color:#2D6A4F;">
                                <?= ucfirst($f['type']) ?>
                            </span>
                            <?php if ($f['rating']): ?>
                            <span><?= str_repeat('⭐', (int)$f['rating']) ?></span>
                            <?php endif; ?>
                            <?php if ($f['is_public']): ?>
                            <span class="history-badge" style="background:#D8F3DC;color:#1B4332;">
                                <i class="fa-solid fa-globe"></i> Public
                            </span>
                            <?php endif; ?>
                        </div>
                        <span class="history-date">
                            @<?= htmlspecialchars($f['username']) ?> ·
                            <?= date('d M Y', strtotime($f['created_at'])) ?>
                        </span>
                    </div>

                    <h3 class="fb-admin-subject"><?= htmlspecialchars($f['subject']) ?></h3>
                    <p class="fb-admin-message"><?= htmlspecialchars($f['message']) ?></p>

                    <div class="fb-admin-actions">
                        <?php if ($f['status'] !== 'approved'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="approve_feedback">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <button type="submit" class="action-btn action-promote">
                                <i class="fa-solid fa-check"></i> Approve &amp; Make Public
                            </button>
                        </form>
                        <?php endif; ?>

                        <?php if ($f['status'] === 'approved'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="toggle_public">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <input type="hidden" name="is_public" value="<?= (int)$f['is_public'] ?>">
                            <button type="submit" class="action-btn action-demote">
                                <i class="fa-solid fa-eye<?= $f['is_public'] ? '-slash' : '' ?>"></i>
                                <?= $f['is_public'] ? 'Hide from Public' : 'Make Public' ?>
                            </button>
                        </form>
                        <?php endif; ?>

                        <?php if ($f['status'] !== 'rejected'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="reject_feedback">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <button type="submit" class="action-btn action-delete">
                                <i class="fa-solid fa-xmark"></i> Reject
                            </button>
                        </form>
                        <?php endif; ?>

                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Delete this feedback permanently?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="delete_feedback">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <button type="submit" class="action-btn action-delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="history-empty"><i class="fa-solid fa-star"></i><p>No feedback found.</p></div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ══ SUPPORT TICKETS ════════════════════════════ -->
    <section class="admin-section">
        <h2 class="admin-section-title">
            <i class="fa-solid fa-ticket"></i> Support Tickets
        </h2>

        <div class="filter-tabs">
            <?php foreach (['all'=>'All','open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed'] as $val=>$label): ?>
            <a href="?fb_status=<?= urlencode($feedbackFilter) ?>&tk_status=<?= $val ?>"
               class="filter-tab <?= $ticketFilter===$val ? 'active' : '' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if ($allTickets->num_rows > 0): ?>
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <?php while ($tk = $allTickets->fetch_assoc()):
                $prColors = ['low'=>'#52B788','medium'=>'#F4A261','high'=>'#e07070'];
                $stColors = [
                    'open'        => 'background:#fef3e8;color:#b55a1a',
                    'in_progress' => 'background:#e8f0fe;color:#1a56b0',
                    'resolved'    => 'background:#D8F3DC;color:#1B4332',
                    'closed'      => 'background:#f0f0f0;color:#555',
                ];
                $sc = $stColors[$tk['status']] ?? $stColors['open'];
            ?>
            <div class="admin-card">
                <div class="fb-admin-top" style="margin-bottom:0.75rem;">
                    <div class="fb-admin-meta">
                        <span class="history-badge" style="<?= $sc ?>">
                            <?= ucfirst(str_replace('_', ' ', $tk['status'])) ?>
                        </span>
                        <span class="history-badge"
                              style="background:#f4faf6;color:<?= $prColors[$tk['priority']] ?>">
                            <?= ucfirst($tk['priority']) ?> priority
                        </span>
                        <span class="history-cat"><?= ucfirst($tk['category']) ?></span>
                    </div>
                    <span class="history-date">
                        @<?= htmlspecialchars($tk['username']) ?> ·
                        <?= htmlspecialchars($tk['email']) ?> ·
                        <?= date('d M Y, h:i A', strtotime($tk['created_at'])) ?>
                    </span>
                </div>

                <h3 class="fb-admin-subject"><?= htmlspecialchars($tk['subject']) ?></h3>
                <p class="fb-admin-message"><?= htmlspecialchars($tk['message']) ?></p>

                <?php if (!empty($tk['admin_reply'])): ?>
                <div class="admin-reply" style="margin:0.75rem 0;">
                    <i class="fa-solid fa-reply"></i>
                    <div>
                        <strong>Your reply:</strong>
                        <p><?= htmlspecialchars($tk['admin_reply']) ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Update form -->
                <form method="POST" style="margin-top:1rem;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="update_ticket">
                    <input type="hidden" name="id" value="<?= (int)$tk['id'] ?>">

                    <div class="field-row-2" style="margin-bottom:0.75rem;">
                        <select name="ticket_status" class="admin-select">
                            <?php foreach (['open','in_progress','resolved','closed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $tk['status']===$s ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $s)) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="ticket_priority" class="admin-select">
                            <?php foreach (['low','medium','high'] as $p): ?>
                            <option value="<?= $p ?>" <?= $tk['priority']===$p ? 'selected' : '' ?>>
                                <?= ucfirst($p) ?> priority
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <textarea name="admin_reply" placeholder="Reply to user (optional — they'll see this in My Submissions)…"
                              rows="3" class="admin-textarea"><?= htmlspecialchars($tk['admin_reply'] ?? '') ?></textarea>

                    <div style="display:flex;gap:0.5rem;margin-top:0.6rem;">
                        <button type="submit" class="action-btn action-promote">
                            <i class="fa-solid fa-floppy-disk"></i> Save
                        </button>
                        <button type="submit" form="" formaction="" name="delete_confirm"
                                class="action-btn action-delete"
                                onclick="this.form.action.value='delete_ticket';this.form.action_field.value='delete_ticket';return confirm('Delete this ticket?')"
                                style="margin-left:auto;">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </form>

                <!-- Separate delete form -->
                <form method="POST" id="del-form-<?= (int)$tk['id'] ?>" style="display:none;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="delete_ticket">
                    <input type="hidden" name="id" value="<?= (int)$tk['id'] ?>">
                </form>
                <button type="button" class="action-btn action-delete"
                        style="margin-top:0.5rem;"
                        onclick="if(confirm('Delete this ticket permanently?')) document.getElementById('del-form-<?= (int)$tk['id'] ?>').submit()">
                    <i class="fa-solid fa-trash"></i> Delete Ticket
                </button>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="admin-card">
            <div class="history-empty">
                <i class="fa-solid fa-ticket"></i>
                <p>No tickets found.</p>
            </div>
        </div>
        <?php endif; ?>
    </section>

</div>

<?php require './includes/footer.php'; ?>

<script>
const successAlert = document.getElementById('success-alert');
if (successAlert) {
    setTimeout(() => {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => successAlert.remove(), 500);
    }, 4000);
}
</script>
<?php $conn->close(); ?>
</body>
</html>
