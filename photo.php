<?php // Course Term Project version 16122026
declare(strict_types=1);

// Serve uploaded food photos safely (direct access to uploads/ is blocked by .htaccess).
require __DIR__ . '/includes/photos.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$name = $_GET['name'] ?? '';
$path = is_string($name) ? photo_path($name) : null;
if (!$path || !is_file($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . PHOTO_TYPES[pathinfo($path, PATHINFO_EXTENSION)]);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: public, max-age=86400');
if ($method === 'GET') {
    readfile($path);
}
