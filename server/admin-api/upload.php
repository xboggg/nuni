<?php
require_once __DIR__ . '/config.php';

// Reads $_FILES['image'], validates it, resizes/compresses it, saves it under
// UPLOAD_DIR with a random name, and returns that filename. Throws on any
// failure so callers can turn it into a clean JSON error response.
function handle_image_upload(string $fieldName, int $maxWidth = 1600, int $maxHeight = 1600): string {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No valid image uploaded');
    }

    $tmpPath = $_FILES[$fieldName]['tmp_name'];
    $info = getimagesize($tmpPath);
    if ($info === false) {
        throw new RuntimeException('File is not a valid image');
    }

    [$width, $height, $type] = $info;

    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = imagecreatefromjpeg($tmpPath);
            break;
        case IMAGETYPE_PNG:
            $src = imagecreatefrompng($tmpPath);
            break;
        case IMAGETYPE_WEBP:
            $src = imagecreatefromwebp($tmpPath);
            break;
        default:
            throw new RuntimeException('Unsupported image type — use JPG, PNG, or WEBP');
    }

    $scale = min(1, $maxWidth / $width, $maxHeight / $height);
    $newWidth = max(1, (int)round($width * $scale));
    $newHeight = max(1, (int)round($height * $scale));

    $dst = imagecreatetruecolor($newWidth, $newHeight);
    // Preserve transparency for PNGs instead of flattening to black.
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.jpg';
    $outPath = UPLOAD_DIR . '/' . $filename;

    // Flatten onto white before JPEG export since JPEG has no alpha channel.
    $flat = imagecreatetruecolor($newWidth, $newHeight);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopy($flat, $dst, 0, 0, 0, 0, $newWidth, $newHeight);
    imagejpeg($flat, $outPath, 85);

    imagedestroy($src);
    imagedestroy($dst);
    imagedestroy($flat);

    return $filename;
}

function delete_image_file(string $filename): void {
    if ($filename === '') return;
    $path = UPLOAD_DIR . '/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

// Videos aren't re-encoded (no ffmpeg on this box) — just validated by MIME
// type and copied through under a random name, same as images get.
function handle_video_upload(string $fieldName): string {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No valid video uploaded');
    }

    $tmpPath = $_FILES[$fieldName]['tmp_name'];
    $mime = mime_content_type($tmpPath);
    $allowed = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Unsupported video type — use MP4, MOV, or WEBM');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $outPath = UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $outPath)) {
        throw new RuntimeException('Failed to save video');
    }

    return $filename;
}
