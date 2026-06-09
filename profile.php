<?php
session_start();
include("connection.php");

// Auth guard
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$userId  = (int)$_SESSION['id'];
$errors  = [];
$success = '';

// ── Handle profile update ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['profileForm'])) {

    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $fname     = trim($_POST['firstName'] ?? '');
    $lname     = trim($_POST['lastName']  ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $addr      = trim($_POST['addr']      ?? '');
    $city      = trim($_POST['city']      ?? '');
    $state     = trim($_POST['state']     ?? '');
    $pincode   = trim($_POST['pincode']   ?? '');

    // Validate
    if (empty($username))                          $errors[] = 'Username is required.';
    if (strlen($username) > 50)                    $errors[] = 'Username must be under 50 characters.';
    if (empty($email))                             $errors[] = 'Email is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!empty($phone) && !preg_match('/^[0-9+\s\-]{7,15}$/', $phone)) $errors[] = 'Please enter a valid phone number.';
    if (!empty($pincode) && !preg_match('/^[0-9]{4,10}$/', $pincode))  $errors[] = 'Please enter a valid pincode.';

    // Check username not taken by another user
    if (empty($errors)) {
        $chk = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $chk->bind_param("si", $username, $userId);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) $errors[] = 'This username is already taken.';
        $chk->close();
    }

    // Check email not taken by another user
    if (empty($errors)) {
        $chk2 = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $chk2->bind_param("si", $email, $userId);
        $chk2->execute();
        $chk2->store_result();
        if ($chk2->num_rows > 0) $errors[] = 'This email is already registered to another account.';
        $chk2->close();
    }

    // Handle photo upload
    $photoPath = null; // null = keep existing

    if (!empty($_FILES['photo']['name'])) {
        $tmpFile  = $_FILES['photo']['tmp_name'];
        $origName = $_FILES['photo']['name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $size     = $_FILES['photo']['size'];

        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Photo upload failed. Please try again.';
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $errors[] = 'Photo must be JPG, PNG, GIF or WebP.';
        } elseif ($size > 3 * 1024 * 1024) {
            $errors[] = 'Photo must be under 3MB.';
        } elseif (!getimagesize($tmpFile)) {
            $errors[] = 'Uploaded file is not a valid image.';
        } else {
            $targetDir = './uploads/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            $newName   = $targetDir . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $origName);
            if (move_uploaded_file($tmpFile, $newName)) {
                $photoPath = $newName;
            } else {
                $errors[] = 'Failed to save photo. Please try again.';
            }
        }
    }

    // Save to DB
    if (empty($errors)) {
        if ($photoPath !== null) {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, first_name=?, last_name=?, phone_number=?, address=?, city=?, state=?, pincode=?, photo=? WHERE id=?");
            $stmt->bind_param("ssssssssssi", $username, $email, $fname, $lname, $phone, $addr, $city, $state, $pincode, $photoPath, $userId);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, first_name=?, last_name=?, phone_number=?, address=?, city=?, state=?, pincode=? WHERE id=?");
            $stmt->bind_param("sssssssssi", $username, $email, $fname, $lname, $phone, $addr, $city, $state, $pincode, $userId);
        }

        if ($stmt->execute()) {
            $_SESSION['username'] = $username;
            $success = 'Profile updated successfully!';
        } else {
            $errors[] = 'Database error. Please try again.';
        }
        $stmt->close();
    }
}

// ── Fetch current user data ───────────────────────────
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── Fetch user score ─────────────────────────────────
$scoreStmt = $conn->prepare("SELECT score, total_shared, total_listed, (SELECT COUNT(*)+1 FROM user_scores us2 WHERE us2.score > us.score) AS rank FROM user_scores us WHERE user_id = ?");
$scoreStmt->bind_param("i", $userId);
$scoreStmt->execute();
$userScore = $scoreStmt->get_result()->fetch_assoc();
$scoreStmt->close();

// ── Fetch user's item stats ───────────────────────────
$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Available') AS available,
        SUM(status = 'Unavailable') AS shared
    FROM items WHERE user_id = ?
");
$statsStmt->bind_param("i", $userId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

// $conn stays open — navbar.php needs it
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/profile.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Page header ────────────────────────────────────── -->
<div class="profile-header-bar">
    <div class="profile-header-inner">
        <h1><i class="fa-solid fa-user-circle"></i> My Profile</h1>
        <p>Manage your account details and preferences.</p>
    </div>
</div>

<div class="profile-page">

    <!-- ── Left sidebar ──────────────────────────────── -->
    <aside class="profile-sidebar">

        <!-- Avatar -->
        <div class="sidebar-avatar">
            <?php if (!empty($user['photo'])): ?>
            <img src="<?= htmlspecialchars($user['photo']) ?>"
                 alt="<?= htmlspecialchars($user['username']) ?>"
                 class="avatar-img" id="avatar-preview">
            <?php else: ?>
            <div class="avatar-initial" id="avatar-initial">
                <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
            </div>
            <?php endif; ?>
            <p class="sidebar-username">@<?= htmlspecialchars($user['username'] ?? '') ?></p>
            <?php if (!empty($user['first_name']) || !empty($user['last_name'])): ?>
            <p class="sidebar-fullname">
                <?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?>
            </p>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="sidebar-stats">
            <div class="stat-box">
                <strong><?= (int)($stats['total'] ?? 0) ?></strong>
                <span>Items Listed</span>
            </div>
            <div class="stat-box">
                <strong><?= (int)($stats['available'] ?? 0) ?></strong>
                <span>Available</span>
            </div>
            <div class="stat-box">
                <strong><?= (int)($stats['shared'] ?? 0) ?></strong>
                <span>Shared</span>
            </div>
        </div>

        <!-- Score card -->
        <?php if ($userScore): ?>
        <div class="sidebar-score">
            <div class="sidebar-score-top">
                <span class="sidebar-score-label">⭐ Your Score</span>
                <span class="sidebar-score-rank">#<?= (int)$userScore['rank'] ?></span>
            </div>
            <div class="sidebar-score-num"><?= number_format((int)$userScore['score']) ?> pts</div>
            <div class="sidebar-score-meta">
                <span><?= (int)$userScore['total_shared'] ?> shared</span>
                <span>·</span>
                <span><?= (int)$userScore['total_listed'] ?> listed</span>
            </div>
            <a href="./leaderboard.php" class="sidebar-score-link">View Leaderboard →</a>
        </div>
        <?php endif; ?>

        <!-- Nav links -->
        <nav class="sidebar-nav">
            <a href="./profile.php" class="sidebar-link active">
                <i class="fa-solid fa-user"></i> Edit Profile
            </a>
            <a href="./itemShared.php" class="sidebar-link">
                <i class="fa-solid fa-box-open"></i> Items Shared
            </a>
            <a href="./itemReceived.php" class="sidebar-link">
                <i class="fa-solid fa-gift"></i> Items Received
            </a>
            <a href="./chatlist.php" class="sidebar-link">
                <i class="fa-solid fa-message"></i> My Chats
            </a>
            <a href="./includes/logout.php" class="sidebar-link sidebar-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </nav>
    </aside>

    <!-- ── Main form area ────────────────────────────── -->
    <main class="profile-main">

        <!-- Alerts -->
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please fix the following:</strong>
                <ul><?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?></ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <form id="profileForm" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="profileForm" value="1">

            <!-- ── Photo upload ───────────────────────── -->
            <div class="form-section">
                <h2 class="section-title">Profile Photo</h2>
                <div class="photo-upload-row">
                    <div class="photo-preview-wrap">
                        <?php if (!empty($user['photo'])): ?>
                        <img src="<?= htmlspecialchars($user['photo']) ?>"
                             alt="Profile" class="photo-preview" id="photo-preview">
                        <?php else: ?>
                        <div class="photo-initial" id="photo-initial">
                            <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="photo-upload-info">
                        <label for="photo" class="upload-photo-btn">
                            <i class="fa-solid fa-camera"></i> Change Photo
                        </label>
                        <input type="file" name="photo" id="photo"
                               accept="image/*" style="display:none">
                        <p class="field-hint">JPG, PNG, GIF or WebP — max 3MB</p>
                        <p class="field-hint" id="photo-name"></p>
                    </div>
                </div>
            </div>

            <!-- ── Personal info ─────────────────────── -->
            <div class="form-section">
                <h2 class="section-title">Personal Information</h2>
                <div class="form-grid">

                    <div class="field-group">
                        <label for="username">
                            <i class="fa-solid fa-at"></i> Username
                        </label>
                        <input type="text" id="username" name="username"
                               value="<?= htmlspecialchars($user['username'] ?? '') ?>"
                               maxlength="50" required>
                    </div>

                    <div class="field-group">
                        <label for="email">
                            <i class="fa-solid fa-envelope"></i> Email
                        </label>
                        <input type="email" id="email" name="email"
                               value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                               required>
                    </div>

                    <div class="field-group">
                        <label for="firstName">
                            <i class="fa-solid fa-user"></i> First Name
                        </label>
                        <input type="text" id="firstName" name="firstName"
                               value="<?= htmlspecialchars($user['first_name'] ?? '') ?>"
                               placeholder="Optional">
                    </div>

                    <div class="field-group">
                        <label for="lastName">
                            <i class="fa-solid fa-user"></i> Last Name
                        </label>
                        <input type="text" id="lastName" name="lastName"
                               value="<?= htmlspecialchars($user['last_name'] ?? '') ?>"
                               placeholder="Optional">
                    </div>

                    <div class="field-group">
                        <label for="phone">
                            <i class="fa-solid fa-phone"></i> Phone Number
                        </label>
                        <input type="tel" id="phone" name="phone"
                               value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>"
                               placeholder="e.g. +91 98765 43210">
                    </div>

                </div>
            </div>

            <!-- ── Address ────────────────────────────── -->
            <div class="form-section">
                <h2 class="section-title">Address</h2>
                <div class="form-grid">

                    <div class="field-group field-full">
                        <label for="addr">
                            <i class="fa-solid fa-house"></i> Street Address
                        </label>
                        <input type="text" id="addr" name="addr"
                               value="<?= htmlspecialchars($user['address'] ?? '') ?>"
                               placeholder="Optional">
                    </div>

                    <div class="field-group">
                        <label for="city">
                            <i class="fa-solid fa-city"></i> City
                        </label>
                        <input type="text" id="city" name="city"
                               value="<?= htmlspecialchars($user['city'] ?? '') ?>"
                               placeholder="Optional">
                    </div>

                    <div class="field-group">
                        <label for="state">
                            <i class="fa-solid fa-map"></i> State
                        </label>
                        <input type="text" id="state" name="state"
                               value="<?= htmlspecialchars($user['state'] ?? '') ?>"
                               placeholder="Optional">
                    </div>

                    <div class="field-group">
                        <label for="pincode">
                            <i class="fa-solid fa-location-pin"></i> Pincode
                        </label>
                        <input type="text" id="pincode" name="pincode"
                               value="<?= htmlspecialchars($user['pincode'] ?? '') ?>"
                               placeholder="Optional" maxlength="10">
                    </div>

                </div>
            </div>

            <!-- ── Submit ─────────────────────────────── -->
            <div class="form-actions">
                <button type="reset" class="cancel-btn">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
                <button type="submit" class="save-btn">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>

        </form>
    </main>
</div>

<?php require './includes/footer.php'; ?>

<script>
// ── Photo preview on select ───────────────────────────
document.getElementById('photo').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;

    document.getElementById('photo-name').textContent = file.name;

    const reader = new FileReader();
    reader.onload = e => {
        // Update sidebar avatar
        const sidebarImg = document.getElementById('avatar-preview');
        const sidebarInit = document.getElementById('avatar-initial');
        if (sidebarImg)  sidebarImg.src = e.target.result;
        if (sidebarInit) { sidebarInit.style.display = 'none'; }

        // Update form preview
        let preview = document.getElementById('photo-preview');
        const initial = document.getElementById('photo-initial');
        if (initial) initial.style.display = 'none';
        if (!preview) {
            preview = document.createElement('img');
            preview.id = 'photo-preview';
            preview.className = 'photo-preview';
            document.querySelector('.photo-preview-wrap').appendChild(preview);
        }
        preview.src = e.target.result;
    };
    reader.readAsDataURL(file);
});

// ── Auto-hide success alert ───────────────────────────
const successAlert = document.querySelector('.alert-success');
if (successAlert) {
    setTimeout(() => {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => successAlert.remove(), 500);
    }, 3000);
}
</script>
</body>
</html>
