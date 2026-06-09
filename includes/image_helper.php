<?php
// ── includes/image_helper.php ─────────────────────────
// Resizes uploaded images to max dimensions using GD
// Returns the saved file path or throws on failure

function resizeAndSaveImage(
    string $tmpPath,
    string $targetPath,
    int    $maxWidth  = 1200,
    int    $maxHeight = 1200,
    int    $quality   = 85
): string {
    $info = getimagesize($tmpPath);
    if (!$info) {
        throw new RuntimeException("Not a valid image file.");
    }

    [$srcW, $srcH, $type] = $info;

    // Load source image based on type
    $src = match($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($tmpPath),
        IMAGETYPE_PNG  => imagecreatefrompng($tmpPath),
        IMAGETYPE_GIF  => imagecreatefromgif($tmpPath),
        IMAGETYPE_WEBP => imagecreatefromwebp($tmpPath),
        default        => throw new RuntimeException("Unsupported image type.")
    };

    if (!$src) {
        throw new RuntimeException("Failed to load image.");
    }

    // Calculate new dimensions maintaining aspect ratio
    $ratio  = min($maxWidth / $srcW, $maxHeight / $srcH, 1); // never upscale
    $newW   = (int)round($srcW * $ratio);
    $newH   = (int)round($srcH * $ratio);

    // Create destination canvas
    $dst = imagecreatetruecolor($newW, $newH);

    // Preserve transparency for PNG/GIF/WebP
    if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
    }

    // Resample
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

    // Save as JPEG for photos, preserve format for PNG/GIF/WebP
    $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
    $saved = match($type) {
        IMAGETYPE_JPEG => imagejpeg($dst, $targetPath, $quality),
        IMAGETYPE_PNG  => imagepng($dst, $targetPath, (int)round((100 - $quality) / 10)),
        IMAGETYPE_GIF  => imagegif($dst, $targetPath),
        IMAGETYPE_WEBP => imagewebp($dst, $targetPath, $quality),
        default        => false
    };

    imagedestroy($src);
    imagedestroy($dst);

    if (!$saved) {
        throw new RuntimeException("Failed to save resized image.");
    }

    return $targetPath;
}
