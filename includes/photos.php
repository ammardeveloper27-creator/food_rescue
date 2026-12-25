<?php // Course Term Project version 16122026
declare(strict_types=1);

const PHOTO_TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

function photo_path(string $name): ?string
{
    return preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $name)
        ? dirname(__DIR__) . '/uploads/' . $name : null;
}

// Validate uploaded image size, extension, real MIME type, and dimensions.
function checked_upload(?array $file): ?array
{
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $name = $file['name'] ?? null;
    $tmp = $file['tmp_name'] ?? null;
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_string($name) || !is_uploaded_file($tmp)) {
        throw new DomainException('The photo upload failed. Choose a photo up to 3 MB.');
    }
    $size = filesize($tmp);
    if (!$size || $size > 3 * 1024 * 1024) {
        throw new DomainException('Choose a non-empty photo up to 3 MB.');
    }
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $extension = $extension === 'jpeg' ? 'jpg' : $extension;
    $expected = PHOTO_TYPES[$extension] ?? null;
    $info = @getimagesize($tmp);
    if (!$expected || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== $expected
        || !$info || $info['mime'] !== $expected || $info[0] > 6000 || $info[1] > 6000) {
        throw new DomainException('Choose a valid JPG, PNG, or WebP image.');
    }
    return [$tmp, $extension];
}

// Save the validated photo into uploads/ with a random hex filename.
function store_photo(array $upload): string
{
    [$tmp, $extension] = $upload;
    do {
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $path = photo_path($name);
    } while (is_file($path));
    if (!move_uploaded_file($tmp, $path)) {
        throw new RuntimeException('Could not save the food photo.');
    }
    return $name;
}

function remove_photo(?string $name): void
{
    $path = $name === null ? null : photo_path($name);
    if ($path && is_file($path)) {
        @unlink($path);
    }
}
