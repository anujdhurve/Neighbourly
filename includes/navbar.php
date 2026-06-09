<?php
// ── navbar.php — FINAL VERSION ────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safe connection — works even if $conn was closed before include
if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_errno) {
    require_once __DIR__ . '/../connection.php';
}

// ── APP_BASE: change to '' if app is at domain root ───
if (!defined('APP_BASE')) {
    define('APP_BASE', '/neighbourly');
}

$navUserId  = isset($_SESSION['id']) ? (int)$_SESSION['id'] : null;
$isAdmin    = 0;
$res_photo  = '';
$notifCount = 0;

if ($navUserId) {
    $navStmt = $conn->prepare("SELECT photo, is_admin FROM users WHERE id = ?");
    $navStmt->bind_param("i", $navUserId);
    $navStmt->execute();
    $navStmt->bind_result($res_photo, $isAdmin);
    $navStmt->fetch();
    $navStmt->close();

    $cntStmt = $conn->prepare("
        SELECT
            (SELECT COUNT(*) FROM message_requests WHERE recipient_id = ? AND status = 'pending') +
            (SELECT COUNT(*) FROM item_requests    WHERE recipient_id = ? AND status = 'pending')
        AS total
    ");
    $cntStmt->bind_param("ii", $navUserId, $navUserId);
    $cntStmt->execute();
    $cntStmt->bind_result($notifCount);
    $cntStmt->fetch();
    $cntStmt->close();
}
?>
<nav class="navbar">

    <!-- ── Left ──────────────────────────────────────── -->
    <div class="navbar-left">
        <a href="<?= APP_BASE ?>/index.php" class="navbar-brand">
            <div class="navbar-logo-mark">
                <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="14" y="38" width="52" height="32" rx="3" fill="#52B788"/>
                    <polygon points="40,10 72,40 8,40" fill="#2D6A4F"/>
                    <rect x="32" y="52" width="16" height="18" rx="8" fill="#1B4332"/>
                    <path d="M40 45 C40 45 30 37 30 31 C30 26 35 23 40 28 C45 23 50 26 50 31 C50 37 40 45 40 45Z" fill="#D8F3DC"/>
                    <rect x="18" y="46" width="10" height="9" rx="2" fill="#D8F3DC" opacity="0.8"/>
                    <rect x="52" y="46" width="10" height="9" rx="2" fill="#D8F3DC" opacity="0.8"/>
                </svg>
            </div>
            <span class="navbar-wordmark">neighbourly</span>
        </a>
        <div class="navbar-links">
            <a href="<?= APP_BASE ?>/explore.php"      class="nav-link"><i class="fa-solid fa-compass"></i> Explore</a>
            <a href="<?= APP_BASE ?>/post.php"          class="nav-link nav-link-share"><i class="fa-solid fa-plus"></i> Share</a>
            <a href="<?= APP_BASE ?>/chatlist.php"      class="nav-link"><i class="fa-solid fa-message"></i> Chats</a>
            <?php if ($isAdmin): ?>
            <a href="<?= APP_BASE ?>/admin.php"         class="nav-link nav-link-admin"><i class="fa-solid fa-shield-halved"></i> Admin</a>
            <a href="<?= APP_BASE ?>/admin_feedback.php" class="nav-link nav-link-admin"><i class="fa-solid fa-ticket"></i> Tickets</a>
            <?php endif; ?>
            <a href="<?= APP_BASE ?>/aboutUs.php"       class="nav-link">About</a>
            <a href="<?= APP_BASE ?>/testimonials.php"  class="nav-link"><i class="fa-solid fa-star"></i> Reviews</a>
            <a href="<?= APP_BASE ?>/leaderboard.php"    class="nav-link"><i class="fa-solid fa-trophy"></i> Leaderboard</a>
            <a href="<?= APP_BASE ?>/feedback.php"      class="nav-link"><i class="fa-solid fa-comments"></i> Feedback</a>
        </div>
    </div>

    <!-- ── Search ────────────────────────────────────── -->
    <div class="navbar-search">
        <form action="<?= APP_BASE ?>/explore.php" method="get" class="search-form">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" name="query" id="search_input"
                   placeholder="Search items…" class="search-input" autocomplete="off">
        </form>
    </div>

    <!-- ── Right ─────────────────────────────────────── -->
    <div class="navbar-right">
        <?php if ($navUserId): ?>

        <!-- Bell -->
        <div class="notif-wrap" id="notif-wrap">
            <button class="notif-btn" id="notif-btn" aria-label="Notifications">
                <i class="fa-solid fa-bell"></i>
                <span class="notif-badge <?= $notifCount > 0 ? '' : 'hidden' ?>" id="notif-badge">
                    <?= (int)$notifCount ?>
                </span>
            </button>

            <div class="notif-dropdown" id="notif-dropdown">
                <div class="notif-dropdown-header">
                    <span>Notifications</span>
                    <div style="display:flex;gap:0.5rem;align-items:center;">
                        <button class="notif-mark-read-btn" id="notif-mark-all" title="Mark all as read">
                            <i class="fa-solid fa-check-double"></i>
                        </button>
                        <button class="notif-close-btn" id="notif-close">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- Message requests -->
                <div class="notif-section-label">
                    <i class="fa-solid fa-envelope"></i> Message Requests
                </div>
                <div id="message-requests-list">
                <?php
                $sql  = "SELECT mr.request_id, u.username, i.name AS item_name
                         FROM message_requests mr
                         JOIN users u ON mr.sender_id = u.id
                         JOIN items i ON mr.item_id   = i.id
                         WHERE mr.recipient_id = ? AND mr.status = 'pending'
                         ORDER BY mr.timestamp DESC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $navUserId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $rid = (int)$row['request_id'];
                        echo "<div class='notif-item' data-request-id='{$rid}'>";
                        echo "<div class='notif-avatar'>" . strtoupper(substr(htmlspecialchars($row['username']), 0, 1)) . "</div>";
                        echo "<div class='notif-body'>";
                        echo "<p><strong>" . htmlspecialchars($row['username']) . "</strong> wants to message you about <strong>" . htmlspecialchars($row['item_name']) . "</strong></p>";
                        echo "<div class='notif-actions'>";
                        echo "<button class='notif-accept-btn'  onclick='acceptMessageRequest({$rid})'>Accept</button>";
                        echo "<button class='notif-decline-btn' onclick='declineMessageRequest({$rid})'>Decline</button>";
                        echo "</div></div></div>";
                    }
                } else {
                    echo "<p class='notif-empty'>No message requests</p>";
                }
                $stmt->close();
                ?>
                </div>

                <!-- Item requests -->
                <div class="notif-section-label">
                    <i class="fa-solid fa-box-open"></i> Item Requests
                </div>
                <div id="item-requests-list">
                <?php
                $sql  = "SELECT ir.request_id, u.username, i.name AS item_name
                         FROM item_requests ir
                         JOIN users u ON ir.sender_id = u.id
                         JOIN items i ON ir.item_id   = i.id
                         WHERE ir.recipient_id = ? AND ir.status = 'pending'
                         ORDER BY ir.created_at DESC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $navUserId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $rid = (int)$row['request_id'];
                        echo "<div class='notif-item' data-request-id='{$rid}'>";
                        echo "<div class='notif-avatar'>" . strtoupper(substr(htmlspecialchars($row['username']), 0, 1)) . "</div>";
                        echo "<div class='notif-body'>";
                        echo "<p><strong>" . htmlspecialchars($row['username']) . "</strong> requested your item <strong>" . htmlspecialchars($row['item_name']) . "</strong></p>";
                        echo "<div class='notif-actions'>";
                        echo "<button class='notif-accept-btn'  onclick='acceptItemRequest({$rid})'>Accept</button>";
                        echo "<button class='notif-decline-btn' onclick='declineItemRequest({$rid})'>Decline</button>";
                        echo "</div></div></div>";
                    }
                } else {
                    echo "<p class='notif-empty'>No item requests</p>";
                }
                $stmt->close();
                ?>
                </div>
            </div>
        </div>

        <!-- Avatar -->
        <a href="<?= APP_BASE ?>/profile.php" class="nav-avatar" title="My Profile">
            <?php if (!empty($res_photo)): ?>
                <img src="<?= htmlspecialchars($res_photo) ?>" alt="Profile">
            <?php else: ?>
                <span><?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?></span>
            <?php endif; ?>
        </a>

        <?php else: ?>
        <a href="<?= APP_BASE ?>/login.php" class="nav-login-btn">Login</a>
        <?php endif; ?>

        <button class="hamburger" id="hamburger" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>

<!-- ── Mobile drawer ─────────────────────────────────── -->
<div class="mobile-drawer" id="mobile-drawer">
    <a href="<?= APP_BASE ?>/explore.php"       class="drawer-link"><i class="fa-solid fa-compass"></i> Explore</a>
    <a href="<?= APP_BASE ?>/post.php"           class="drawer-link"><i class="fa-solid fa-plus"></i> Share Item</a>
    <a href="<?= APP_BASE ?>/chatlist.php"       class="drawer-link"><i class="fa-solid fa-message"></i> Chats</a>
    <a href="<?= APP_BASE ?>/testimonials.php"   class="drawer-link"><i class="fa-solid fa-star"></i> Reviews</a>
    <a href="<?= APP_BASE ?>/leaderboard.php"     class="drawer-link"><i class="fa-solid fa-trophy"></i> Leaderboard</a>
    <a href="<?= APP_BASE ?>/feedback.php"       class="drawer-link"><i class="fa-solid fa-comments"></i> Feedback</a>
    <a href="<?= APP_BASE ?>/aboutUs.php"        class="drawer-link"><i class="fa-solid fa-circle-info"></i> About</a>
    <?php if ($isAdmin): ?>
    <a href="<?= APP_BASE ?>/admin.php"          class="drawer-link"><i class="fa-solid fa-shield-halved"></i> Admin</a>
    <a href="<?= APP_BASE ?>/admin_feedback.php" class="drawer-link"><i class="fa-solid fa-ticket"></i> Tickets</a>
    <?php endif; ?>
    <?php if ($navUserId): ?>
    <a href="<?= APP_BASE ?>/itemShared.php"     class="drawer-link"><i class="fa-solid fa-box-open"></i> Items Shared</a>
    <a href="<?= APP_BASE ?>/itemReceived.php"   class="drawer-link"><i class="fa-solid fa-gift"></i> Items Received</a>
    <a href="<?= APP_BASE ?>/profile.php"        class="drawer-link"><i class="fa-solid fa-user"></i> Profile</a>
    <a href="<?= APP_BASE ?>/includes/logout.php" class="drawer-link drawer-logout">
        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
    </a>
    <?php else: ?>
    <a href="<?= APP_BASE ?>/login.php"          class="drawer-link"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
    <?php endif; ?>
</div>
<div class="drawer-overlay" id="drawer-overlay"></div>

<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
const APP_BASE = '<?= APP_BASE ?>';

// ── Notification dropdown ─────────────────────────────
const notifBtn      = document.getElementById('notif-btn');
const notifDropdown = document.getElementById('notif-dropdown');
const notifClose    = document.getElementById('notif-close');
const notifBadge    = document.getElementById('notif-badge');

notifBtn && notifBtn.addEventListener('click', e => {
    e.stopPropagation();
    notifDropdown.classList.toggle('open');
});
notifClose && notifClose.addEventListener('click', () => notifDropdown.classList.remove('open'));
document.addEventListener('click', e => {
    const wrap = document.getElementById('notif-wrap');
    if (wrap && !wrap.contains(e.target)) notifDropdown && notifDropdown.classList.remove('open');
});

function updateBadge(delta) {
    const next = Math.max(0, (parseInt(notifBadge.textContent) || 0) + delta);
    notifBadge.textContent = next;
    notifBadge.classList.toggle('hidden', next === 0);
}

// ── Mobile drawer ─────────────────────────────────────
const hamburger     = document.getElementById('hamburger');
const mobileDrawer  = document.getElementById('mobile-drawer');
const drawerOverlay = document.getElementById('drawer-overlay');

function openDrawer()  { mobileDrawer.classList.add('open');    drawerOverlay.classList.add('open');    hamburger.classList.add('open'); }
function closeDrawer() { mobileDrawer.classList.remove('open'); drawerOverlay.classList.remove('open'); hamburger.classList.remove('open'); }

hamburger     && hamburger.addEventListener('click',    () => mobileDrawer.classList.contains('open') ? closeDrawer() : openDrawer());
drawerOverlay && drawerOverlay.addEventListener('click', closeDrawer);

// ── Pusher ────────────────────────────────────────────
<?php if ($navUserId): ?>
const pusher  = new Pusher('149d5000036ee6d6283a', { cluster: 'ap2' });
const channel = pusher.subscribe('notifications-channel');

// ── Handle acceptance/decline notifications ───────────
channel.bind('request-updated', function(data) {
    if (data.recipient_id !== <?= (int)$navUserId ?>) return;

    // Show toast notification
    showToast(data.title || 'Notification', data.body || data.message || '', data.link || '');

    // Update unread badge
    updateBadge(+1);

    // Add to notification dropdown
    addAcceptanceNotif(data);
});

function showToast(title, body, link) {
    // Remove existing toast if any
    const existing = document.getElementById('nb-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'nb-toast';
    toast.innerHTML = `
        <div class="nb-toast-icon">${title.charAt(0)}</div>
        <div class="nb-toast-body">
            <strong>${title}</strong>
            <p>${body}</p>
        </div>
        <button class="nb-toast-close" onclick="this.parentElement.remove()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    `;
    if (link) {
        toast.style.cursor = 'pointer';
        toast.addEventListener('click', (e) => {
            if (e.target.closest('.nb-toast-close')) return;
            window.location.href = link;
        });
    }
    document.body.appendChild(toast);

    // Auto-remove after 6 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(120%)';
            setTimeout(() => toast.remove(), 400);
        }
    }, 6000);
}

function addAcceptanceNotif(data) {
    // Add a visual entry in the notifications dropdown
    const type  = data.type || '';
    const isGood = type.includes('accepted');
    const icon  = isGood ? '✅' : '❌';
    const list  = document.getElementById('item-requests-list');

    const el = document.createElement('div');
    el.className = 'notif-item notif-item-result';
    el.innerHTML = `
        <div class="notif-avatar" style="background:${isGood ? '#D8F3DC;color:#2D6A4F' : '#fee2e2;color:#991b1b'}">${icon}</div>
        <div class="notif-body">
            <p>${data.body || data.message || ''}</p>
            ${data.link ? `<a href="${data.link}" class="notif-view-link">View →</a>` : ''}
        </div>`;
    list.prepend(el);
}

channel.bind('new-notification', function(data) {
    if (data.recipient_id !== <?= (int)$navUserId ?>) return;

    const list = data.type === 'message_request'
        ? document.getElementById('message-requests-list')
        : document.getElementById('item-requests-list');

    // Remove empty placeholder
    const empty = list.querySelector('.notif-empty');
    if (empty) empty.remove();

    const initial = data.sender_username ? data.sender_username.charAt(0).toUpperCase() : '?';
    const el = document.createElement('div');
    el.className = 'notif-item';
    el.setAttribute('data-request-id', data.request_id);

    if (data.type === 'message_request') {
        el.innerHTML = `
            <div class="notif-avatar">${initial}</div>
            <div class="notif-body">
                <p><strong>${data.sender_username}</strong> wants to message you about <strong>${data.item_name}</strong></p>
                <div class="notif-actions">
                    <button class="notif-accept-btn"  onclick="acceptMessageRequest(${data.request_id})">Accept</button>
                    <button class="notif-decline-btn" onclick="declineMessageRequest(${data.request_id})">Decline</button>
                </div>
            </div>`;
    } else {
        el.innerHTML = `
            <div class="notif-avatar">${initial}</div>
            <div class="notif-body">
                <p><strong>${data.sender_username}</strong> requested your item <strong>${data.item_name}</strong></p>
                <div class="notif-actions">
                    <button class="notif-accept-btn"  onclick="acceptItemRequest(${data.request_id})">Accept</button>
                    <button class="notif-decline-btn" onclick="declineItemRequest(${data.request_id})">Decline</button>
                </div>
            </div>`;
    }

    list.prepend(el);
    updateBadge(+1);
});
<?php endif; ?>

// ── Request handlers ──────────────────────────────────
function removeNotifItem(requestId) {
    const el = document.querySelector(`.notif-item[data-request-id="${requestId}"]`);
    if (el) { el.remove(); updateBadge(-1); }
}

function handleRequest(url, requestId, action) {
    const notifEl = document.querySelector(`.notif-item[data-request-id="${requestId}"]`);
    if (notifEl) notifEl.querySelectorAll('button').forEach(b => { b.disabled = true; b.style.opacity = '0.5'; });

    fetch(APP_BASE + url, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ request_id: requestId, action: action })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            removeNotifItem(requestId);
        } else {
            if (notifEl) notifEl.querySelectorAll('button').forEach(b => { b.disabled = false; b.style.opacity = ''; });
            alert('Error: ' + (data.message || 'Something went wrong.'));
        }
    })
    .catch(() => {
        if (notifEl) notifEl.querySelectorAll('button').forEach(b => { b.disabled = false; b.style.opacity = ''; });
        alert('Network error. Please try again.');
    });
}

// ── Mark all notifications read ──────────────────────
const markAllBtn = document.getElementById('notif-mark-all');
markAllBtn && markAllBtn.addEventListener('click', () => {
    fetch(APP_BASE + '/includes/mark_notifications_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({})
    }).then(() => {
        // Reset badge
        notifBadge.textContent = '0';
        notifBadge.classList.add('hidden');
        // Remove all result notifs from dropdown
        document.querySelectorAll('.notif-item-result').forEach(el => el.remove());
    }).catch(err => console.error('Mark read error:', err));
});

function acceptMessageRequest(id)  { handleRequest('/includes/handle_message_request.php', id, 'accept');  }
function declineMessageRequest(id) { handleRequest('/includes/handle_message_request.php', id, 'decline'); }
function acceptItemRequest(id)     { handleRequest('/includes/handle_item_request.php',    id, 'accept');  }
function declineItemRequest(id)    { handleRequest('/includes/handle_item_request.php',    id, 'decline'); }
</script>