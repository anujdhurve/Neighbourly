<?php
// ── chat.php — FINAL FIXED VERSION ───────────────────
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

include 'connection.php';

$userId     = (int)$_SESSION['id'];
$receiverId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($receiverId === 0 || $receiverId === $userId) {
    header('Location: chatlist.php');
    exit();
}

// ── Mark incoming messages as seen ────────────────────
$upd = $conn->prepare("UPDATE messages SET seen = 1 WHERE sender_id = ? AND receiver_id = ?");
$upd->bind_param("ii", $receiverId, $userId);
$upd->execute();
$upd->close();

// ── Fetch receiver info ───────────────────────────────
$recStmt = $conn->prepare("SELECT username, photo FROM users WHERE id = ?");
$recStmt->bind_param("i", $receiverId);
$recStmt->execute();
$recResult = $recStmt->get_result();

if ($recResult->num_rows === 0) {
    header('Location: chatlist.php');
    exit();
}

$receiver         = $recResult->fetch_assoc();
$receiverUsername = $receiver['username'];
$receiverPhoto    = $receiver['photo'] ?? '';
$recStmt->close();

// ── Fetch message history ─────────────────────────────
$msgStmt = $conn->prepare("
    SELECT *, DATE(timestamp) AS message_date
    FROM messages
    WHERE (sender_id = ? AND receiver_id = ?)
       OR (sender_id = ? AND receiver_id = ?)
    ORDER BY timestamp ASC
");
$msgStmt->bind_param("iiii", $userId, $receiverId, $receiverId, $userId);
$msgStmt->execute();
$messages = $msgStmt->get_result();
$msgStmt->close();

// ── IMPORTANT: Do NOT close $conn here ───────────────
// navbar.php needs $conn to fetch notifications and user photo.
// $conn will be closed naturally at end of script.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($receiverUsername) ?> — Chat</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/chat.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<div class="chat-page">
    <div class="chat-window">

        <!-- ── Chat header ─────────────────────────────── -->
        <div class="chat-header">
            <a href="./chatlist.php" class="back-btn" title="Back to chats">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div class="chat-header-avatar">
                <?php if (!empty($receiverPhoto)): ?>
                <img src="<?= htmlspecialchars($receiverPhoto) ?>"
                     alt="<?= htmlspecialchars($receiverUsername) ?>">
                <?php else: ?>
                <span><?= strtoupper(substr($receiverUsername, 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="chat-header-info">
                <h2><?= htmlspecialchars($receiverUsername) ?></h2>
                <span class="chat-header-sub">Neighbourly member</span>
            </div>
            <a href="./user.php?id=<?= $receiverId ?>" class="view-profile-link" title="View profile">
                <i class="fa-solid fa-user"></i>
            </a>
        </div>

        <!-- ── Messages area ───────────────────────────── -->
        <div class="messages-area" id="messages-area">

            <?php
            $currentDate = null;
            while ($row = $messages->fetch_assoc()):
                $msgDate = $row['message_date'];
                $isSent  = ((int)$row['sender_id'] === $userId);

                if ($currentDate !== $msgDate):
                    $currentDate = $msgDate;
                    $today       = date('Y-m-d');
                    $yesterday   = date('Y-m-d', strtotime('-1 day'));
                    if      ($msgDate === $today)     $label = 'Today';
                    elseif  ($msgDate === $yesterday) $label = 'Yesterday';
                    else                              $label = date('F j, Y', strtotime($msgDate));
            ?>
            <div class="date-divider"><span><?= htmlspecialchars($label) ?></span></div>
            <?php endif; ?>

            <div class="message-wrap <?= $isSent ? 'sent' : 'received' ?>">
                <?php if (!$isSent): ?>
                <div class="msg-avatar">
                    <?php if (!empty($receiverPhoto)): ?>
                    <img src="<?= htmlspecialchars($receiverPhoto) ?>" alt="">
                    <?php else: ?>
                    <span><?= strtoupper(substr($receiverUsername, 0, 1)) ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="message-bubble">
                    <p><?= htmlspecialchars($row['message']) ?></p>
                    <span class="msg-time">
                        <?= date('h:i A', strtotime($row['timestamp'])) ?>
                        <?php if ($isSent): ?>
                        <i class="fa-solid <?= $row['seen'] ? 'fa-check-double tick-read' : 'fa-check tick-sent' ?>"></i>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <?php endwhile; ?>

            <!-- Typing indicator -->
            <div class="typing-indicator hidden" id="typing-indicator">
                <div class="msg-avatar">
                    <?php if (!empty($receiverPhoto)): ?>
                    <img src="<?= htmlspecialchars($receiverPhoto) ?>" alt="">
                    <?php else: ?>
                    <span><?= strtoupper(substr($receiverUsername, 0, 1)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="typing-bubble">
                    <span></span><span></span><span></span>
                </div>
            </div>

        </div><!-- /messages-area -->

        <!-- ── Input bar ───────────────────────────────── -->
        <div class="chat-input-bar">
            <form id="chat-form" class="chat-input-form">
                <input type="text" id="message-input"
                       placeholder="Type a message…"
                       autocomplete="off" maxlength="1000">
                <button type="submit" class="send-btn" id="send-btn" disabled>
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>

    </div><!-- /chat-window -->
</div><!-- /chat-page -->

<!-- Pusher loaded by navbar.php -->
<script>
// ── Constants ─────────────────────────────────────────
const USER_ID        = <?= (int)$userId ?>;
const RECEIVER_ID    = <?= (int)$receiverId ?>;
const RECEIVER_NAME  = <?= json_encode($receiverUsername) ?>;
const RECEIVER_PHOTO = <?= json_encode($receiverPhoto) ?>;

// ── Use APP_BASE defined by navbar ────────────────────
// APP_BASE is set in navbar.php — e.g. '/neighbourly'
const SEND_URL = (typeof APP_BASE !== 'undefined' ? APP_BASE : '') + '/includes/send_message.php';

const messagesArea = document.getElementById('messages-area');
const msgInput     = document.getElementById('message-input');
const sendBtn      = document.getElementById('send-btn');
const chatForm     = document.getElementById('chat-form');

// ── Scroll to bottom on load ──────────────────────────
function scrollToBottom(smooth = false) {
    messagesArea.scrollTo({
        top: messagesArea.scrollHeight,
        behavior: smooth ? 'smooth' : 'auto'
    });
}
scrollToBottom();

// ── Enable send button when input has text ────────────
msgInput.addEventListener('input', () => {
    sendBtn.disabled = msgInput.value.trim().length === 0;
});

// ── HTML escape helper ────────────────────────────────
function escapeHtml(text) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(text));
    return d.innerHTML;
}

function formatTime(date) {
    return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
}

// ── Build message bubble ──────────────────────────────
function buildBubble(message, isSent, time, tickState = 'sent') {
    const wrap   = document.createElement('div');
    wrap.className = `message-wrap ${isSent ? 'sent' : 'received'}`;

    if (!isSent) {
        const av = document.createElement('div');
        av.className = 'msg-avatar';
        av.innerHTML = RECEIVER_PHOTO
            ? `<img src="${escapeHtml(RECEIVER_PHOTO)}" alt="">`
            : `<span>${RECEIVER_NAME.charAt(0).toUpperCase()}</span>`;
        wrap.appendChild(av);
    }

    // tickState: 'sent' = single grey, 'delivered' = double grey, 'read' = double blue
    let tickHtml = '';
    if (isSent) {
        if (tickState === 'sent')
            tickHtml = `<i class="fa-solid fa-check tick-sent"></i>`;
        else if (tickState === 'delivered')
            tickHtml = `<i class="fa-solid fa-check-double tick-delivered"></i>`;
        else if (tickState === 'read')
            tickHtml = `<i class="fa-solid fa-check-double tick-read"></i>`;
    }

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    bubble.innerHTML = `<p>${escapeHtml(message)}</p><span class="msg-time">${time}${tickHtml}</span>`;
    wrap.appendChild(bubble);
    return wrap;
}

function appendBubble(bubble) {
    const indicator = document.getElementById('typing-indicator');
    messagesArea.insertBefore(bubble, indicator);
    scrollToBottom(true);
}

// ── Send message ──────────────────────────────────────
// ── Send message function ────────────────────────────
let isSending = false; // prevent double send

function sendMessage(message) {
    if (isSending || !message) return;
    isSending = true;

    // Optimistic UI — show bubble immediately
    appendBubble(buildBubble(message, true, formatTime(new Date())));
    msgInput.value   = '';
    sendBtn.disabled = true;

    fetch(SEND_URL, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ receiver_id: RECEIVER_ID, message: message })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            console.error('Send failed:', data.error || data.message);
        }
    })
    .catch(err => {
        console.error('Network error:', err);
    })
    .finally(() => {
        isSending        = false;
        sendBtn.disabled = msgInput.value.trim().length === 0;
    });
}

chatForm.addEventListener('submit', e => {
    e.preventDefault();
    const message = msgInput.value.trim();
    if (message) sendMessage(message);
});

// ── Enter to send ─────────────────────────────────────
msgInput.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        const msg = msgInput.value.trim();
        if (msg.length > 0) sendMessage(msg);
    }
});

// ── Notify sender of delivery ────────────────────────
// Called AFTER channel subscription is confirmed — so sender is guaranteed to be listening
function notifyDelivered() {
    fetch(APP_BASE + '/includes/mark_seen.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ sender_id: RECEIVER_ID, action: 'delivered' })
    }).then(r => r.json())
      .then(d => console.log('Delivered notify:', d))
      .catch(e => console.log('Deliver error:', e));
}

// ── Pusher realtime ───────────────────────────────────
const chatPusher = new Pusher('149d5000036ee6d6283a', {
    cluster:   'ap2',
    encrypted: true
});

// Unified channel — sorted IDs so both users use same channel name
const chatChannelName = `chat-channel-${Math.min(USER_ID, RECEIVER_ID)}-${Math.max(USER_ID, RECEIVER_ID)}`;

// Subscribe only after Pusher is fully connected
chatPusher.connection.bind('connected', function() {
    //console.log('Pusher connected — subscribing to', chatChannelName);
    const chatChannel = chatPusher.subscribe(chatChannelName);

    chatChannel.bind('pusher:subscription_succeeded', function() {
       // console.log('Subscription active on', chatChannelName);
        // NOW safe to notify — channel is live and sender is listening
        notifyDelivered();
    });

    chatChannel.bind('new-message', function(data) {
       // console.log('new-message received:', data);
        if (parseInt(data.sender) === USER_ID) return;

        // Show incoming message bubble
        appendBubble(buildBubble(data.message, false, formatTime(new Date())));

        // Since receiver has chat open — mark as READ immediately (blue ticks)
        fetch(APP_BASE + '/includes/mark_seen.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ sender_id: parseInt(data.sender), action: 'read' })
        }).catch(e => console.log('Mark seen error:', e));
    });

    // Sender listens: receiver DELIVERED (opened chat) — double grey ticks
    chatChannel.bind('messages-delivered', function(data) {
        if (parseInt(data.delivered_to) === RECEIVER_ID) {
            document.querySelectorAll('.tick-sent').forEach(el => {
                el.classList.remove('fa-check', 'tick-sent');
                el.classList.add('fa-check-double', 'tick-delivered');
            });
        }
    });

    // Sender listens: receiver READ (actively in chat) — double blue ticks
    chatChannel.bind('messages-seen', function(data) {
        if (parseInt(data.seen_by) === RECEIVER_ID) {
            document.querySelectorAll('.tick-sent, .tick-delivered').forEach(el => {
                el.classList.remove('fa-check', 'fa-check-double', 'tick-sent', 'tick-delivered');
                el.classList.add('fa-check-double', 'tick-read');
            });
        }
    });
});

// If already connected (reconnect case), subscribe immediately
if (chatPusher.connection.state === 'connected') {
    const chatChannel = chatPusher.subscribe(chatChannelName);

    // Notify sender of delivery right away — already connected
    notifyDelivered();

    chatChannel.bind('new-message', function(data) {
      //  console.log('new-message received (already connected):', data);
        if (parseInt(data.sender) === USER_ID) return;
        appendBubble(buildBubble(data.message, false, formatTime(new Date())));
        fetch(APP_BASE + '/includes/mark_seen.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ sender_id: parseInt(data.sender), action: 'read' })
        }).catch(e => console.log('Mark seen error:', e));
    });

    chatChannel.bind('messages-delivered', function(data) {
        if (parseInt(data.delivered_to) === RECEIVER_ID) {
            document.querySelectorAll('.tick-sent').forEach(el => {
                el.classList.remove('fa-check', 'tick-sent');
                el.classList.add('fa-check-double', 'tick-delivered');
            });
        }
    });

    chatChannel.bind('messages-seen', function(data) {
        if (parseInt(data.seen_by) === RECEIVER_ID) {
            document.querySelectorAll('.tick-sent, .tick-delivered').forEach(el => {
                el.classList.remove('fa-check', 'fa-check-double', 'tick-sent', 'tick-delivered');
                el.classList.add('fa-check-double', 'tick-read');
            });
        }
    });
}
</script>
</body>
</html>