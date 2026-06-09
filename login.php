<?php
session_start();

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

include "connection.php";

$login_error    = '';
$signup_error   = '';
$signup_success = '';

// ── LOGIN ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login-btn'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $login_error = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (empty($email) || empty($pass)) {
            $login_error = 'Please fill in all fields.';
        } else {
            $stmt = $conn->prepare("SELECT id, username, password, is_admin FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                $row = $res->fetch_assoc();
                if (password_verify($pass, $row['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['id']       = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['is_admin'] = $row['is_admin'];
                    unset($_SESSION['csrf_token']);
                    header('Location: ' . ($row['is_admin'] == 1 ? 'admin.php' : 'index.php'));
                    exit();
                } else {
                    $login_error = 'Incorrect email or password.';
                }
            } else {
                $login_error = 'Incorrect email or password.';
            }
            $stmt->close();
        }
    }
}

// ── SIGN UP ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup-btn'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $signup_error = 'Invalid request. Please try again.';
    } else {
        $name  = trim($_POST['susername'] ?? '');
        $email = trim($_POST['semail'] ?? '');
        $pass  = $_POST['pass'] ?? '';
        $cpass = $_POST['cpass'] ?? '';
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name) || empty($email) || empty($pass) || empty($cpass) || empty($phone)) {
            $signup_error = 'Please fill in all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $signup_error = 'Please enter a valid email address.';
        } elseif (strlen($pass) < 6) {
            $signup_error = 'Password must be at least 6 characters.';
        } elseif ($pass !== $cpass) {
            $signup_error = 'Passwords do not match.';
        } elseif (!preg_match('/^[0-9+\s\-]{7,15}$/', $phone)) {
            $signup_error = 'Please enter a valid phone number.';
        } else {
            $chkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $chkEmail->bind_param("s", $email);
            $chkEmail->execute();
            $chkEmail->store_result();

            if ($chkEmail->num_rows > 0) {
                $signup_error = 'This email is already registered.';
            } else {
                $chkUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $chkUser->bind_param("s", $name);
                $chkUser->execute();
                $chkUser->store_result();

                if ($chkUser->num_rows > 0) {
                    $signup_error = 'This username is already taken.';
                } else {
                    $passwd = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                    $ins    = $conn->prepare("INSERT INTO users (username, email, password, phone_number) VALUES (?, ?, ?, ?)");
                    $ins->bind_param("ssss", $name, $email, $passwd, $phone);
                    if ($ins->execute()) {
                        $signup_success = 'Account created! You can now log in.';
                    } else {
                        $signup_error = 'Registration failed. Please try again.';
                    }
                    $ins->close();
                }
                $chkUser->close();
            }
            $chkEmail->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neighbourly — Login</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/login.css">
</head>
<body>

<div class="page-wrap">

    <!-- ══ LEFT PANEL ══════════════════════════════════ -->
    <div class="left-panel">

        <div class="brand">
            <div class="logo-mark">
                <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="14" y="38" width="52" height="32" rx="3" fill="#52B788"/>
                    <polygon points="40,10 72,40 8,40" fill="#2D6A4F"/>
                    <rect x="32" y="52" width="16" height="18" rx="8" fill="#1B4332"/>
                    <path d="M40 45 C40 45 30 37 30 31 C30 26 35 23 40 28 C45 23 50 26 50 31 C50 37 40 45 40 45Z" fill="#D8F3DC"/>
                    <rect x="18" y="46" width="10" height="9" rx="2" fill="#D8F3DC" opacity="0.8"/>
                    <rect x="52" y="46" width="10" height="9" rx="2" fill="#D8F3DC" opacity="0.8"/>
                </svg>
            </div>
            <h1 class="brand-name">neighbourly</h1>
            <p class="brand-tagline">from your hearts to your neighbours</p>
        </div>

        <div class="left-features">
            <div class="feature-item">
                <span class="feature-icon"><i class="fa-solid fa-box-open"></i></span>
                <span>Share items you no longer need</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="fa-solid fa-people-group"></i></span>
                <span>Connect with your community</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon"><i class="fa-solid fa-leaf"></i></span>
                <span>Reduce waste, spread joy</span>
            </div>
        </div>

        <p class="left-footer">&copy; 2025 Neighbourly. All rights reserved.</p>
    </div>

    <!-- ══ RIGHT PANEL ═════════════════════════════════ -->
    <div class="right-panel">
        <div class="form-card">

            <!-- Tab switcher -->
            <div class="tab-bar">
                <button class="tab-btn active" id="tab-login" type="button">Login</button>
                <button class="tab-btn" id="tab-signup" type="button">Sign Up</button>
                <div class="tab-slider"></div>
            </div>

            <!-- ── LOGIN FORM ── -->
            <form class="auth-form" id="login-form" action="login.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <?php if ($login_error): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($login_error) ?>
                </div>
                <?php endif; ?>

                <div class="field-group">
                    <label for="login-email">Email address</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="login-email" name="email"
                            placeholder="you@example.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            autocomplete="email" required>
                    </div>
                </div>

                <div class="field-group">
                    <label for="login-password">Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="login-password" name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password" required>
                        <button type="button" class="eye-btn" data-target="login-password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" name="login-btn" class="submit-btn">
                    Login &nbsp;<i class="fa-solid fa-arrow-right"></i>
                </button>

                <p class="switch-hint">Don't have an account?
                    <a href="#" id="go-signup">Sign up free</a>
                </p>
            </form>

            <!-- ── SIGN UP FORM ── -->
            <form class="auth-form hidden" id="signup-form" action="login.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <?php if ($signup_error): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($signup_error) ?>
                </div>
                <?php endif; ?>

                <?php if ($signup_success): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($signup_success) ?>
                </div>
                <?php endif; ?>

                <div class="field-row">
                    <div class="field-group">
                        <label for="su-username">Username</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user input-icon"></i>
                            <input type="text" id="su-username" name="susername"
                                placeholder="Pick a username"
                                value="<?= htmlspecialchars($_POST['susername'] ?? '') ?>"
                                autocomplete="username" required>
                        </div>
                    </div>
                    <div class="field-group">
                        <label for="su-phone">Phone</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="tel" id="su-phone" name="phone"
                                placeholder="+91 98765 43210"
                                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                autocomplete="tel" required>
                        </div>
                    </div>
                </div>

                <div class="field-group">
                    <label for="su-email">Email address</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="su-email" name="semail"
                            placeholder="you@example.com"
                            value="<?= htmlspecialchars($_POST['semail'] ?? '') ?>"
                            autocomplete="email" required>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="su-pass">Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="su-pass" name="pass"
                                placeholder="Min. 6 characters"
                                autocomplete="new-password" required>
                            <button type="button" class="eye-btn" data-target="su-pass">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="field-group">
                        <label for="su-cpass">Confirm Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="su-cpass" name="cpass"
                                placeholder="Repeat password"
                                autocomplete="new-password" required>
                            <button type="button" class="eye-btn" data-target="su-cpass">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="strength-wrap">
                    <div class="strength-bar">
                        <div class="strength-fill" id="strength-fill"></div>
                    </div>
                    <span class="strength-label" id="strength-label"></span>
                </div>

                <button type="submit" name="signup-btn" class="submit-btn">
                    Create Account &nbsp;<i class="fa-solid fa-arrow-right"></i>
                </button>

                <p class="switch-hint">Already have an account?
                    <a href="#" id="go-login">Log in</a>
                </p>
            </form>

        </div><!-- /form-card -->
    </div><!-- /right-panel -->
</div><!-- /page-wrap -->

<script src="./assets/js/login.js"></script>
</body>
</html>