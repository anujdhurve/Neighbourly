<?php
session_start();
include "connection.php";

if (isset($_SESSION['id'])) {
    header('Location: index.php');
    exit();
}

// Rate limit: 3 reset requests per 10 minutes
require_once __DIR__ . '/includes/rate_limit.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    rateLimit('password_reset', 3, 600);

    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            // Generate secure token
            $token     = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            // Delete any existing tokens for this user
            $del = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $del->bind_param("i", $user['id']);
            $del->execute();
            $del->close();

            // Store token
            $ins = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $ins->bind_param("iss", $user['id'], $token, $expiresAt);
            $ins->execute();
            $ins->close();

            // Send email
            require_once __DIR__ . '/includes/mailer.php';
            $resetUrl = env('APP_URL') . "/reset_password.php?token={$token}";
            $sent = sendPasswordResetEmail($email, $user['username'], $resetUrl);
        }

        // Always show success — don't reveal if email exists (anti-enumeration)
        $success = "If that email is registered, you'll receive a reset link shortly. Check your inbox (and spam folder).";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/login.css">
</head>
<body>

<div class="page-wrap">

    <!-- Left panel -->
    <div class="left-panel">
        <div class="brand">
            <div class="navbar-logo-mark" style="width:72px;height:72px;background:rgba(255,255,255,0.13);border-radius:12px;padding:8px;">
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
        <div class="left-features">
            <div class="feature-item">
                <span class="feature-icon"><i class="fa-solid fa-lock"></i></span>
                <span>Secure password reset via email</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="fa-solid fa-clock"></i></span>
                <span>Reset link valid for 1 hour</span>
            </div>
        </div>
        <p class="left-footer">&copy; 2025 Neighbourly. All rights reserved.</p>
    </div>

    <!-- Right panel -->
    <div class="right-panel">
        <div class="form-card">
            <h2 style="font-family:'Georgia',serif;font-size:1.4rem;color:#1B4332;margin-bottom:0.5rem;">
                Forgot your password?
            </h2>
            <p style="font-size:0.88rem;color:#6c8f7d;margin-bottom:1.75rem;">
                Enter your email and we'll send you a reset link.
            </p>

            <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom:1rem;">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom:1rem;">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
            </div>
            <?php else: ?>

            <form method="POST" action="forgot_password.php" novalidate>
                <div class="field-group" style="margin-bottom:1.25rem;">
                    <label for="email">Email address</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email"
                               placeholder="you@example.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required autocomplete="email">
                    </div>
                </div>
                <button type="submit" class="submit-btn">
                    <i class="fa-solid fa-paper-plane"></i> Send Reset Link
                </button>
            </form>

            <?php endif; ?>

            <p class="switch-hint" style="margin-top:1.25rem;">
                Remember it? <a href="./login.php">Back to login</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>
