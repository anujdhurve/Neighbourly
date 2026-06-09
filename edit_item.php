<?php
session_start();
include "connection.php";

// ── Auth ──────────────────────────────────────────────
if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['id'];
$item_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id === 0) {
    header('Location: itemShared.php');
    exit();
}

// ── Fetch item — verify ownership ─────────────────────
$stmt = $conn->prepare("SELECT * FROM items WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $item_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: itemShared.php');
    exit();
}

$item = $result->fetch_assoc();
$stmt->close();

// ── Categories ────────────────────────────────────────
$catResult  = $conn->query("SELECT name FROM category ORDER BY name ASC");
$categories = [];
while ($c = $catResult->fetch_assoc()) $categories[] = $c['name'];

$errors  = [];
$success = '';

// ── Handle POST ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category    = trim($_POST['category']    ?? '');
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location']    ?? '');
    $condition   = trim($_POST['condition']   ?? '');
    $status      = trim($_POST['status']      ?? '');

    // Validate
    if (empty($category) || !in_array($category, $categories)) $errors[] = 'Please select a valid category.';
    if (empty($title) || strlen($title) > 255)                  $errors[] = 'Title is required (max 255 chars).';
    if (empty($description))                                     $errors[] = 'Description is required.';
    if (empty($location))                                        $errors[] = 'Location is required.';
    if (!in_array($condition, ['New', 'Good', 'Bad', 'Too Bad'])) $errors[] = 'Invalid condition.';
    if (!in_array($status, ['Available', 'Unavailable', 'Reserved'])) $errors[] = 'Invalid status.';

    // Handle new image uploads (optional)
    $existingImages = json_decode($item['images'], true) ?? [];
    $uploadedFiles  = $existingImages; // start with existing

    if (!empty($_FILES['imageUpload']['name'][0])) {
        require_once __DIR__ . '/includes/image_helper.php';
        $targetDir = 'uploads/';
        $newImages = [];

        foreach ($_FILES['imageUpload']['name'] as $key => $name) {
            if ($_FILES['imageUpload']['error'][$key] !== UPLOAD_ERR_OK) continue;

            $tmpFile = $_FILES['imageUpload']['tmp_name'][$key];
            $ext     = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $size    = $_FILES['imageUpload']['size'][$key];

            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) continue;
            if ($size > 5 * 1024 * 1024) { $errors[] = htmlspecialchars($name) . " exceeds 5MB."; continue; }
            if (!getimagesize($tmpFile))  { $errors[] = htmlspecialchars($name) . " is not a valid image."; continue; }

            $newName = $targetDir . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
            if (move_uploaded_file($tmpFile, $newName)) {
                try { resizeAndSaveImage($newName, $newName, 1200, 1200, 85); } catch (Exception $e) {}
                $newImages[] = $newName;
            }
        }

        if (!empty($newImages)) {
            $uploadedFiles = $newImages; // replace with new images
        }
    }

    if (empty($errors)) {
        $images = json_encode($uploadedFiles);
        $upd = $conn->prepare("UPDATE items SET category=?, name=?, description=?, location=?, `condition`=?, status=?, images=? WHERE id=? AND user_id=?");
        $upd->bind_param("sssssssii", $category, $title, $description, $location, $condition, $status, $images, $item_id, $user_id);

        if ($upd->execute()) {
            $success = 'Item updated successfully!';
            // Refresh item data
            $item['category']    = $category;
            $item['name']        = $title;
            $item['description'] = $description;
            $item['location']    = $location;
            $item['condition']   = $condition;
            $item['status']      = $status;
            $item['images']      = $images;
        } else {
            $errors[] = 'Database error. Please try again.';
        }
        $upd->close();
    }
}

// $conn stays open — navbar.php needs it
$currentImages = json_decode($item['images'], true) ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/post.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<div class="post-header">
    <div class="post-header-inner">
        <h1><i class="fa-solid fa-pen-to-square"></i> Edit Item</h1>
        <p>Update your listing details below.</p>
    </div>
</div>

<div class="post-page">

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><strong>Please fix:</strong><ul>
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul></div>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success" id="success-alert">
        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
        <a href="./item.php?id=<?= $item_id ?>" style="margin-left:1rem;font-weight:700;color:#1B4332;">
            View listing →
        </a>
    </div>
    <?php endif; ?>

    <form id="edit-form" action="edit_item.php?id=<?= $item_id ?>" method="POST" enctype="multipart/form-data" novalidate>

        <div class="post-grid">

            <!-- ── LEFT ─────────────────────────────── -->
            <div class="post-left">

                <div class="field-group">
                    <label><i class="fa-solid fa-tag"></i> Category</label>
                    <select name="category" required>
                        <?php foreach ($categories as $cat):
                            $sel = ($item['category'] === $cat) ? 'selected' : ''; ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $sel ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field-group">
                    <label><i class="fa-solid fa-heading"></i> Title</label>
                    <input type="text" name="title"
                           value="<?= htmlspecialchars($item['name']) ?>"
                           maxlength="255" required>
                </div>

                <div class="field-group">
                    <label><i class="fa-solid fa-align-left"></i> Description</label>
                    <textarea name="description" rows="5" required><?= htmlspecialchars(strip_tags($item['description'] ?? '')) ?></textarea>
                </div>

                <div class="field-group">
                    <label><i class="fa-solid fa-location-dot"></i> Location</label>
                    <input type="text" name="location"
                           value="<?= htmlspecialchars($item['location']) ?>" required>
                </div>

                <div class="field-group">
                    <label><i class="fa-solid fa-star-half-stroke"></i> Condition</label>
                    <div class="condition-pills">
                        <?php
                        $conditions = ['New', 'Good', 'Bad', 'Too Bad'];
                        $icons      = ['fa-star', 'fa-thumbs-up', 'fa-thumbs-down', 'fa-trash-can'];
                        foreach ($conditions as $i => $c):
                            $checked = ($item['condition'] === $c) ? 'checked' : '';
                        ?>
                        <label class="cond-pill">
                            <input type="radio" name="condition" value="<?= $c ?>" <?= $checked ?> required>
                            <span><i class="fa-solid <?= $icons[$i] ?>"></i> <?= $c ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="field-group">
                    <label><i class="fa-solid fa-circle-dot"></i> Status</label>
                    <select name="status">
                        <?php foreach (['Available', 'Unavailable', 'Reserved'] as $s):
                            $sel = ($item['status'] === $s) ? 'selected' : ''; ?>
                        <option value="<?= $s ?>" <?= $sel ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <!-- ── RIGHT: images ─────────────────────── -->
            <div class="post-right">

                <!-- Current images -->
                <?php if (!empty($currentImages)): ?>
                <div class="field-group">
                    <label><i class="fa-solid fa-images"></i> Current Photos</label>
                    <p class="field-hint">Upload new photos below to replace these.</p>
                    <div class="current-images-grid">
                        <?php foreach ($currentImages as $img): ?>
                        <div class="current-img-wrap">
                            <img src="./<?= htmlspecialchars($img) ?>" alt="Current photo">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="field-group">
                    <label><i class="fa-solid fa-camera"></i> Replace Photos (optional)</label>
                    <p class="field-hint">Upload new photos to replace existing ones. Leave empty to keep current photos.</p>
                </div>

                <div class="drop-zone" id="drop-zone">
                    <input type="file" id="imageUpload" name="imageUpload[]"
                           accept="image/*" multiple style="display:none">
                    <div class="drop-zone-inner" id="drop-trigger">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <p>Drag &amp; drop new photos here</p>
                        <span>or</span>
                        <button type="button" class="browse-btn"
                                onclick="document.getElementById('imageUpload').click()">
                            Browse files
                        </button>
                    </div>
                </div>

                <div class="preview-grid" id="preview-grid"></div>
                <p class="upload-count" id="upload-count"></p>

            </div>
        </div>

        <div class="submit-row">
            <a href="./item.php?id=<?= $item_id ?>" class="cancel-link">
                <i class="fa-solid fa-xmark"></i> Cancel
            </a>
            <button type="submit" class="share-btn">
                <i class="fa-solid fa-floppy-disk"></i> Save Changes
            </button>
        </div>

    </form>
</div>

<?php require './includes/footer.php'; ?>

<style>
.current-images-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.6rem;
    margin-top: 0.5rem;
}
.current-img-wrap {
    aspect-ratio: 1;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid #D8F3DC;
}
.current-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.alert-success { display:flex; align-items:center; gap:0.6rem; padding:0.75rem 1rem; border-radius:8px; background:#D8F3DC; border:1px solid #b7e4c7; color:#1B4332; font-weight:500; margin-bottom:1rem; }
</style>

<script>
// Image upload preview (same as post.php)
const imageInput  = document.getElementById('imageUpload');
const previewGrid = document.getElementById('preview-grid');
const uploadCount = document.getElementById('upload-count');
const dropZone    = document.getElementById('drop-zone');
let files = [];

function addFiles(newFiles) {
    Array.from(newFiles).forEach(file => {
        if (files.length >= 5) return;
        if (files.some(f => f.name === file.name && f.size === file.size)) return;
        files.push(file);
        const reader = new FileReader();
        reader.onload = e => {
            const item = document.createElement('div');
            item.className = 'preview-item';
            item.innerHTML = `<img src="${e.target.result}" alt=""><button type="button" class="remove-img"><i class="fa-solid fa-xmark"></i></button>`;
            item.querySelector('.remove-img').addEventListener('click', () => {
                files = files.filter(f => f !== file);
                item.remove();
                syncInput();
                uploadCount.textContent = files.length > 0 ? `${files.length} photo(s) selected` : '';
            });
            previewGrid.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
    syncInput();
    uploadCount.textContent = files.length > 0 ? `${files.length} photo(s) selected` : '';
}

function syncInput() {
    const dt = new DataTransfer();
    files.forEach(f => dt.items.add(f));
    imageInput.files = dt.files;
}

imageInput.addEventListener('change', () => addFiles(imageInput.files));
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => { e.preventDefault(); dropZone.classList.remove('drag-over'); addFiles(e.dataTransfer.files); });
document.getElementById('drop-trigger').addEventListener('click', e => { if (e.target.tagName !== 'BUTTON') imageInput.click(); });

// Auto-hide success alert
const alert = document.getElementById('success-alert');
if (alert) setTimeout(() => { alert.style.opacity='0'; alert.style.transition='opacity 0.5s'; setTimeout(()=>alert.remove(),500); }, 4000);
</script>
</body>
</html>
