<?php
session_start();
include("connection.php");

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

$user_id   = (int)$_SESSION['id'];
$errors    = [];
$success   = false;

// ── Fetch categories ──────────────────────────────────
$catResult  = $conn->query("SELECT name FROM category ORDER BY name ASC");
$categories = [];
while ($c = $catResult->fetch_assoc()) $categories[] = $c['name'];

// ── Handle POST ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category    = trim($_POST['category']    ?? '');
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location']    ?? '');
    $condition   = trim($_POST['condition']   ?? '');

    // Validate
    if (empty($category))    $errors[] = 'Please select a category.';
    if (empty($title))       $errors[] = 'Title is required.';
    if (strlen($title) > 255) $errors[] = 'Title must be under 255 characters.';
    if (empty($description)) $errors[] = 'Description is required.';
    if (empty($location))    $errors[] = 'Location is required.';
    if (!in_array($condition, ['New', 'Good', 'Bad', 'Too Bad'])) $errors[] = 'Please select a valid condition.';
    if (!in_array($category, $categories)) $errors[] = 'Please select a valid category.';

    // Validate images
    $uploadedFiles = [];
    $targetDir     = 'uploads/';

    if (!isset($_FILES['imageUpload']) || empty($_FILES['imageUpload']['name'][0])) {
        $errors[] = 'Please upload at least one image.';
    } else {
        if (!is_dir($targetDir) || !is_writable($targetDir)) {
            $errors[] = 'Upload directory is not accessible. Please contact the administrator.';
        } else {
            foreach ($_FILES['imageUpload']['name'] as $key => $name) {
                if ($_FILES['imageUpload']['error'][$key] !== UPLOAD_ERR_OK) {
                    $errors[] = "Upload error for file: " . htmlspecialchars($name);
                    continue;
                }

                $tmpFile  = $_FILES['imageUpload']['tmp_name'][$key];
                $fileSize = $_FILES['imageUpload']['size'][$key];
                $ext      = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $errors[] = "Invalid file type: " . htmlspecialchars($name) . ". Allowed: jpg, jpeg, png, gif, webp.";
                    continue;
                }

                if ($fileSize > 5 * 1024 * 1024) {
                    $errors[] = htmlspecialchars($name) . " exceeds the 5MB size limit.";
                    continue;
                }

                // Verify it's actually an image
                if (!getimagesize($tmpFile)) {
                    $errors[] = htmlspecialchars($name) . " is not a valid image file.";
                    continue;
                }

                $newName = $targetDir . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
                if (move_uploaded_file($tmpFile, $newName)) {
                    // Resize to max 1200px — saves storage and speeds up loads
                    require_once __DIR__ . '/includes/image_helper.php';
                    try { resizeAndSaveImage($newName, $newName, 1200, 1200, 85); } catch (Exception $e) { error_log('Image resize: ' . $e->getMessage()); }
                    $uploadedFiles[] = $newName;
                } else {
                    $errors[] = "Failed to save: " . htmlspecialchars($name);
                }
            }
        }
    }

    // Insert if no errors
    if (empty($errors)) {
        $filePaths = json_encode($uploadedFiles);
        $stmt = $conn->prepare("INSERT INTO items (category, name, description, location, `condition`, images, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $category, $title, $description, $location, $condition, $filePaths, $user_id);

        if ($stmt->execute()) {
            $newId   = $stmt->insert_id;
            $success = true;
            $stmt->close();
            // Update user score — +2 for listing
            require_once __DIR__ . '/includes/notification_helper.php';
            updateUserScore($conn, $user_id);
            // Redirect to itemShared so user can see their new listing
            header("Location: itemShared.php?posted=1");
            exit();
        } else {
            $errors[] = 'Database error. Please try again.';
        }
        $stmt->close();
    }
}

// $conn stays open — navbar.php needs it
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share an Item — Neighbourly</title>
    <link rel="icon" href="./assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/navbar.css">
    <link rel="stylesheet" href="./assets/css/post.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>

<?php require './includes/navbar.php'; ?>

<!-- ── Page header ────────────────────────────────────── -->
<div class="post-header">
    <div class="post-header-inner">
        <h1><i class="fa-solid fa-plus-circle"></i> Share an Item</h1>
        <p>List an unused item and make a neighbour's day.</p>
    </div>
</div>

<div class="post-page">

    <!-- ── Error / success alerts ─────────────────────── -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>
            <strong>Please fix the following:</strong>
            <ul>
                <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <form id="post-form" action="post.php" method="POST" enctype="multipart/form-data" novalidate>

        <div class="post-grid">

            <!-- ── LEFT: form fields ─────────────────── -->
            <div class="post-left">

                <!-- Category -->
                <div class="field-group">
                    <label for="category">
                        <i class="fa-solid fa-tag"></i> Category
                    </label>
                    <select name="category" id="category" required>
                        <option value="" disabled selected>Select a category…</option>
                        <?php foreach ($categories as $cat):
                            $sel = (($_POST['category'] ?? '') === $cat) ? 'selected' : '';
                        ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $sel ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Title -->
                <div class="field-group">
                    <label for="title">
                        <i class="fa-solid fa-heading"></i> Title
                    </label>
                    <input type="text" id="title" name="title"
                           placeholder="e.g. Wooden bookshelf, Blue school bag…"
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                           maxlength="255" required>
                    <span class="char-counter" id="title-counter">0 / 255</span>
                </div>

                <!-- Description -->
                <div class="field-group">
                    <label for="description">
                        <i class="fa-solid fa-align-left"></i> Description
                    </label>
                    <textarea name="description" id="description"
                              placeholder="Describe the item — size, colour, material, why you're sharing it…"
                              rows="5" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <!-- Location -->
                <div class="field-group">
                    <label for="location">
                        <i class="fa-solid fa-location-dot"></i> Location
                    </label>
                    <div class="location-input-wrap">
                        <input type="text" id="location" name="location"
                               placeholder="e.g. Howrah, West Bengal"
                               value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                               required>
                        <button type="button" class="detect-btn" id="detect-loc-btn"
                                title="Detect my location">
                            <i class="fa-solid fa-crosshairs"></i>
                            <span>Detect</span>
                        </button>
                    </div>
                    <span class="field-hint" id="loc-hint"></span>
                </div>

                <!-- Condition -->
                <div class="field-group">
                    <label><i class="fa-solid fa-star-half-stroke"></i> Condition</label>
                    <div class="condition-pills">
                        <?php
                        $conditions = ['New', 'Good', 'Bad', 'Too Bad'];
                        $icons      = ['fa-star', 'fa-thumbs-up', 'fa-thumbs-down', 'fa-trash-can'];
                        foreach ($conditions as $i => $c):
                            $checked = (($_POST['condition'] ?? 'Good') === $c) ? 'checked' : '';
                        ?>
                        <label class="cond-pill">
                            <input type="radio" name="condition" value="<?= $c ?>" <?= $checked ?> required>
                            <span><i class="fa-solid <?= $icons[$i] ?>"></i> <?= $c ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- ── RIGHT: image upload ───────────────── -->
            <div class="post-right">

                <div class="field-group">
                    <label><i class="fa-solid fa-images"></i> Photos</label>
                    <p class="field-hint">Upload up to 5 photos. JPG, PNG, GIF or WebP — max 5MB each.</p>
                </div>

                <!-- Drop zone -->
                <div class="drop-zone" id="drop-zone">
                    <input type="file" id="imageUpload" name="imageUpload[]"
                           accept="image/*" multiple style="display:none">
                    <div class="drop-zone-inner" id="drop-trigger">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <p>Drag &amp; drop photos here</p>
                        <span>or</span>
                        <button type="button" class="browse-btn" onclick="document.getElementById('imageUpload').click()">
                            Browse files
                        </button>
                    </div>
                </div>

                <!-- Preview grid -->
                <div class="preview-grid" id="preview-grid"></div>

                <p class="upload-count" id="upload-count"></p>

            </div>
        </div>

        <!-- Submit -->
        <div class="submit-row">
            <a href="./explore.php" class="cancel-link">
                <i class="fa-solid fa-xmark"></i> Cancel
            </a>
            <button type="submit" class="share-btn" id="share-btn">
                <i class="fa-solid fa-share-nodes"></i> Share Item
            </button>
        </div>

    </form>
</div>

<?php require './includes/footer.php'; ?>

<script>
// ── Character counter ─────────────────────────────────
const titleInput   = document.getElementById('title');
const titleCounter = document.getElementById('title-counter');
titleInput.addEventListener('input', () => {
    const len = titleInput.value.length;
    titleCounter.textContent = `${len} / 255`;
    titleCounter.style.color = len > 230 ? '#e74c3c' : '';
});
// init
titleCounter.textContent = `${titleInput.value.length} / 255`;

// ── Location detection ────────────────────────────────
document.getElementById('detect-loc-btn').addEventListener('click', function () {
    const hint = document.getElementById('loc-hint');
    hint.textContent = 'Detecting…';
    hint.style.color = '#52B788';

    if (!navigator.geolocation) {
        hint.textContent = 'Geolocation not supported by your browser.';
        hint.style.color = '#e74c3c';
        return;
    }

    navigator.geolocation.getCurrentPosition(pos => {
        const { latitude: lat, longitude: lon } = pos.coords;
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`)
            .then(r => r.json())
            .then(data => {
                if (data && data.address) {
                    const city    = data.address.city || data.address.town || data.address.village || '';
                    const state   = data.address.state   || '';
                    const country = data.address.country || '';
                    document.getElementById('location').value = `${city}, ${state}, ${country}`;
                    hint.textContent = '✓ Location detected';
                    hint.style.color = '#2D6A4F';
                } else {
                    hint.textContent = 'Could not fetch address.';
                    hint.style.color = '#e74c3c';
                }
            })
            .catch(() => {
                hint.textContent = 'Error fetching address.';
                hint.style.color = '#e74c3c';
            });
    }, err => {
        hint.textContent = 'Location access denied.';
        hint.style.color = '#e74c3c';
    });
});

// ── Image upload & preview ────────────────────────────
const imageInput  = document.getElementById('imageUpload');
const previewGrid = document.getElementById('preview-grid');
const uploadCount = document.getElementById('upload-count');
const dropZone    = document.getElementById('drop-zone');
const MAX_FILES   = 5;
let   files       = [];

function updateCount() {
    uploadCount.textContent = files.length > 0 ? `${files.length} photo${files.length > 1 ? 's' : ''} selected` : '';
}

function isDuplicate(file) {
    return files.some(f => f.name === file.name && f.size === file.size);
}

function addFiles(newFiles) {
    Array.from(newFiles).forEach(file => {
        if (files.length >= MAX_FILES) return;
        if (isDuplicate(file)) return;
        files.push(file);
        renderPreview(file);
    });
    syncInput();
    updateCount();
}

function renderPreview(file) {
    const reader = new FileReader();
    reader.onload = e => {
        const item = document.createElement('div');
        item.className = 'preview-item';
        item.dataset.name = file.name;
        item.innerHTML = `
            <img src="${e.target.result}" alt="${file.name}">
            <button type="button" class="remove-img" title="Remove">
                <i class="fa-solid fa-xmark"></i>
            </button>
        `;
        item.querySelector('.remove-img').addEventListener('click', () => {
            files = files.filter(f => f.name !== file.name || f.size !== file.size);
            item.remove();
            syncInput();
            updateCount();
        });
        previewGrid.appendChild(item);
    };
    reader.readAsDataURL(file);
}

function syncInput() {
    const dt = new DataTransfer();
    files.forEach(f => dt.items.add(f));
    imageInput.files = dt.files;
}

imageInput.addEventListener('change', () => addFiles(imageInput.files));

// Drag & drop
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', ()  => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    addFiles(e.dataTransfer.files);
});

// Click drop zone inner area
document.getElementById('drop-trigger').addEventListener('click', e => {
    if (e.target.tagName !== 'BUTTON') imageInput.click();
});

// ── Submit: validate before sending ──────────────────
document.getElementById('post-form').addEventListener('submit', function (e) {
    const shareBtn = document.getElementById('share-btn');
    shareBtn.disabled = true;
    shareBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sharing…';

    // Re-enable if PHP returns errors (page doesn't redirect)
    setTimeout(() => {
        shareBtn.disabled = false;
        shareBtn.innerHTML = '<i class="fa-solid fa-share-nodes"></i> Share Item';
    }, 8000);
});
</script>
</body>
</html>
