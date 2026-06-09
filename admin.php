<?php
session_start();

// ── Auth guard — redirect instead of die() ────────────
if (!isset($_SESSION['id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

include "connection.php";

$adminId  = (int)$_SESSION['id'];
$success  = '';
$error    = '';

// ── CSRF token ────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ── Handle add category ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $catName = trim($_POST['category_name'] ?? '');
        if (empty($catName)) {
            $error = 'Category name cannot be empty.';
        } elseif (strlen($catName) > 100) {
            $error = 'Category name must be under 100 characters.';
        } else {
            // Check duplicate
            $chk = $conn->prepare("SELECT id FROM category WHERE LOWER(name) = LOWER(?)");
            $chk->bind_param("s", $catName);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'A category with this name already exists.';
            } else {
                $ins = $conn->prepare("INSERT INTO category (name) VALUES (?)");
                $ins->bind_param("s", $catName);
                if ($ins->execute()) {
                    $success = "Category \"" . htmlspecialchars($catName) . "\" added successfully!";
                } else {
                    $error = 'Database error. Please try again.';
                }
                $ins->close();
            }
            $chk->close();
        }
    }
}

// ── Fetch analytics ───────────────────────────────────
$totalUsers    = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$totalAdmins   = $conn->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetch_row()[0];
$totalItems    = $conn->query("SELECT COUNT(*) FROM items")->fetch_row()[0];
$availItems    = $conn->query("SELECT COUNT(*) FROM items WHERE status='Available'")->fetch_row()[0];
$sharedItems   = $conn->query("SELECT COUNT(*) FROM items WHERE status='Unavailable'")->fetch_row()[0];
$totalMessages = $conn->query("SELECT COUNT(*) FROM messages")->fetch_row()[0];

// Most popular category
$popCatRow = $conn->query("SELECT category, COUNT(*) AS cnt FROM items GROUP BY category ORDER BY cnt DESC LIMIT 1")->fetch_assoc();
$popularCat = $popCatRow ? $popCatRow['category'] . ' (' . $popCatRow['cnt'] . ')' : 'N/A';

// Recent signups
$recentUsers = $conn->query("SELECT id, username, email, is_admin, phone_number FROM users ORDER BY id DESC LIMIT 5");

// ── Fetch categories ──────────────────────────────────
$categories = $conn->query("SELECT * FROM category ORDER BY name ASC");

// ── Fetch all users ───────────────────────────────────
$usersStmt = $conn->prepare("SELECT id, username, email, phone_number, is_admin FROM users WHERE id != ? ORDER BY is_admin DESC, username ASC");
$usersStmt->bind_param("i", $adminId);
$usersStmt->execute();
$users = $usersStmt->get_result();
$usersStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/admin.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php include './includes/navbar.php'; ?>

<!-- ── Page header ────────────────────────────────────── -->
<div class="admin-header">
    <div class="admin-header-inner">
        <div>
            <h1><i class="fa-solid fa-shield-halved"></i> Admin Panel</h1>
            <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>. Manage your platform here.</p>
        </div>
        <a href="./includes/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
        </a>
    </div>
</div>

<div class="admin-page">

    <!-- ══ ANALYTICS ═════════════════════════════════ -->
    <section class="admin-section">
        <h2 class="admin-section-title">
            <i class="fa-solid fa-chart-line"></i> Site Analytics
        </h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#D8F3DC;color:#2D6A4F;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($totalUsers) ?></strong>
                    <span>Total Users</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fef3e8;color:#F4A261;">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($totalAdmins) ?></strong>
                    <span>Admins</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#D8F3DC;color:#2D6A4F;">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($totalItems) ?></strong>
                    <span>Total Listings</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5e9;color:#388e3c;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($availItems) ?></strong>
                    <span>Available</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#D8F3DC;color:#2D6A4F;">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($sharedItems) ?></strong>
                    <span>Items Shared</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fef3e8;color:#F4A261;">
                    <i class="fa-solid fa-message"></i>
                </div>
                <div class="stat-info">
                    <strong><?= number_format($totalMessages) ?></strong>
                    <span>Messages Sent</span>
                </div>
            </div>
            <div class="stat-card stat-card-wide">
                <div class="stat-icon" style="background:#D8F3DC;color:#2D6A4F;">
                    <i class="fa-solid fa-star"></i>
                </div>
                <div class="stat-info">
                    <strong><?= htmlspecialchars($popularCat) ?></strong>
                    <span>Most Popular Category</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ CATEGORIES ════════════════════════════════ -->
    <section class="admin-section">
        <h2 class="admin-section-title">
            <i class="fa-solid fa-tag"></i> Categories
        </h2>

        <!-- Add category form -->
        <div class="admin-card">
            <h3 class="card-subtitle">Add New Category</h3>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i> <?= $success ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form class="add-category-form" method="POST" action="admin.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <div class="inline-form">
                    <input type="text" name="category_name"
                           placeholder="e.g. Electronics, Furniture…"
                           maxlength="100" required>
                    <button type="submit" name="add_category" class="btn-primary">
                        <i class="fa-solid fa-plus"></i> Add Category
                    </button>
                </div>
            </form>
        </div>

        <!-- Category table -->
        <div class="admin-card">
            <h3 class="card-subtitle">Existing Categories</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $categories->fetch_assoc()): ?>
                        <tr>
                            <td class="td-muted"><?= (int)$row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                            <td>
                                <a href="./includes/delete_category.php?id=<?= (int)$row['id'] ?>"
                                   class="action-btn action-delete"
                                   onclick="return confirm('Delete category \'<?= htmlspecialchars(addslashes($row['name'])) ?>\'? This cannot be undone.')">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ══ MANAGE USERS ══════════════════════════════ -->
    <section class="admin-section">
        <h2 class="admin-section-title">
            <i class="fa-solid fa-users"></i> Manage Users
        </h2>
        <div class="admin-card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-initial">
                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                                        <span class="td-muted">#<?= (int)$user['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="td-muted"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="td-muted"><?= htmlspecialchars($user['phone_number'] ?? '—') ?></td>
                            <td>
                                <span class="role-badge <?= $user['is_admin'] ? 'role-admin' : 'role-user' ?>">
                                    <?= $user['is_admin'] ? 'Admin' : 'User' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['is_admin'] == 0): ?>
                                <a href="./includes/make_admin.php?id=<?= (int)$user['id'] ?>"
                                   class="action-btn action-promote"
                                   onclick="return confirm('Make <?= htmlspecialchars(addslashes($user['username'])) ?> an admin?')">
                                    <i class="fa-solid fa-shield-halved"></i> Make Admin
                                </a>
                                <?php else: ?>
                                <a href="./includes/remove_admin.php?id=<?= (int)$user['id'] ?>"
                                   class="action-btn action-demote"
                                   onclick="return confirm('Remove admin rights from <?= htmlspecialchars(addslashes($user['username'])) ?>?')">
                                    <i class="fa-solid fa-user-minus"></i> Remove Admin
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

</div><!-- /admin-page -->

<?php require './includes/footer.php'; ?>

<script>
// Auto-hide success alert after 4 seconds
const successAlert = document.querySelector('.alert-success');
if (successAlert) {
    setTimeout(() => {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => successAlert.remove(), 500);
    }, 4000);
}
</script>
</body>
</html>
