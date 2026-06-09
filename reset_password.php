<?php
session_start();
include "connection.php";

if (isset($_SESSION['id'])) {
    header('Location: index.php');
    exit();
}

$token  = trim($_GET['token'] ?? '');
$error  = '';
$success = '';
$validToken = false;
$userId = null;

// ── Validate token ────────────────────────────────────
if (empty($token) || strlen($token) !== 64) {
    $error = 'Invalid or missing reset token.';
} else {
    $stmt = $conn->prepare("SELECT user_id, expires_at FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $reset  = $result->fetch_assoc();
    $stmt->close();

    if (!$reset) {
        $error = 'This reset link is invalid or has already been used.';
    } elseif (strtotime($reset['expires_at']) < time()) {
        $error = 'This reset link has expired. Please request a new one.';
        // Clean up expired token
        $del = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $del->bind_param("s", $token);
        $del->execute();
        $del->close();
    } else {
        $validToken = true;
        $userId     = (int)$reset['user_id'];
    }
}

// ── Handle password change ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $pass  = $_POST['password']         ?? '';
    $cpass = $_POST['confirm_password'] ?? '';

    if (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $cpass) {
        $error = 'Passwords do not match.';
    } else {
        $hashed = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
        $upd    = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->bind_param("si", $hashed, $userId);

        if ($upd->execute()) {
            // Delete used token
            $del = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
            $del->bind_param("s", $token);
            $del->execute();
            $del->close();

            $success    = 'Password updated successfully! You can now log in.';
            $validToken = false; // Hide form
        } else {
            $error = 'Failed to update password. Please try again.';
        }
        $upd->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/login.css">
</head>
<body>

<div class="page-wrap">
    <div class="left-panel">
        <div class="brand">
            <div style="width:72px;height:72px;background:rgba(255,255,255,0.13);border-radius:12px;padding:8px;">
                <svg viewBox="0 0 80 80" fill="none">
                    <rect x="14" y="38" width="52" height="32" rx="3" fill="#52B788"/>
                    <polygon points="40,10 72,40 8,40" fill="#2D6A4F"/>
                    <rect x="32" y="52" width="16" height="18" rx="8" fill="#1B4332"/>
                    <path d="M40 45 C40 45 30 37 30 31 C30 26 35 23 40 28 C45 23 50 26 50 31 C50 37 40 45 40 45Z" fill="#D8F3DC"/>
                </svg>
            </div>
            <h1 class="brand-name">neighbourly</h1>
            <p class="brand-tagline">from your hearts to your neighbours</p>
        </div>
        <p class="left-footer">&copy; 2025 Neighbourly. All rights reserved.</p>
    </div>

    <div class="right-panel">
        <div class="form-card">
            <h2 style="font-family:'Georgia',serif;font-size:1.4rem;color:#1B4332;margin-bottom:0.5rem;">
                Reset your password
            </h2>
            <p style="font-size:0.88rem;color:#6c8f7d;margin-bottom:1.75rem;">
                Choose a strong new password for your account.
            </p>

            <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom:1rem;">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
                <?php if (!$validToken): ?>
                <br><a href="./forgot_password.php" style="color:#991b1b;font-weight:700;">Request a new link →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom:1.25rem;">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
            </div>
            <a href="./login.php" class="submit-btn" style="text-decoration:none;justify-content:center;">
                <i class="fa-solid fa-right-to-bracket"></i> Go to Login
            </a>
            <?php elseif ($validToken): ?>

            <form method="POST" action="reset_password.php?token=<?= htmlspecialchars($token) ?>" novalidate>
                <div class="field-group" style="margin-bottom:1rem;">
                    <label for="password">New Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="password" name="password"
                               placeholder="Min. 6 characters"
                               autocomplete="new-password" required>
                        <button type="button" class="eye-btn" data-target="password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="strength-wrap" style="margin-bottom:1rem;">
                    <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                    <span class="strength-label" id="strength-label"></span>
                </div>

                <div class="field-group" style="margin-bottom:1.25rem;">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="confirm_password" name="confirm_password"
                               placeholder="Repeat password"
                               autocomplete="new-password" required>
                        <button type="button" class="eye-btn" data-target="confirm_password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fa-solid fa-floppy-disk"></i> Set New Password
                </button>
            </form>

            <?php endif; ?>

            <p class="switch-hint" style="margin-top:1.25rem;">
                <a href="./login.php">← Back to login</a>
            </p>
        </div>
    </div>
</div>

<script>
// Eye toggle
document.querySelectorAll('.eye-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = document.getElementById(this.dataset.target);
        const icon  = this.querySelector('i');
        input.type = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });
});

// Password strength
const passInput = document.getElementById('password');
const fill = document.getElementById('strength-fill');
const label = document.getElementById('strength-label');
const levels = [
    {color:'#e74c3c',label:'Weak',  width:'25%'},
    {color:'#e67e22',label:'Fair',  width:'50%'},
    {color:'#f4a261',label:'Good',  width:'75%'},
    {color:'#2D6A4F',label:'Strong',width:'100%'},
];
passInput && passInput.addEventListener('input', function() {
    const pw = this.value;
    if (!pw) { fill.style.width='0%'; label.textContent=''; return; }
    let score = 0;
    if (pw.length>=6) score++;
    if (pw.length>=10) score++;
    if (/[A-Z]/.test(pw)&&/[a-z]/.test(pw)) score++;
    if (/\d/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    const lvl = levels[Math.min(Math.floor(score/5*4),3)];
    fill.style.width=lvl.width; fill.style.background=lvl.color;
    label.textContent=lvl.label; label.style.color=lvl.color;
});
</script>
</body>
</html>
