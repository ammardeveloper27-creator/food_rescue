<?php // Course Term Project version 16122026
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Keep the browser header on one line. Do not log account data or passwords.
    $agent = preg_replace('/[\x00-\x1f\x7f]/', ' ', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    $entry = gmdate('Y-m-d\TH:i:s\Z') . "\tusername=user_agent\tuser_agent=" . substr($agent, 0, 300) . PHP_EOL;
    if (@file_put_contents(__DIR__ . '/storage/homepage.log', $entry, FILE_APPEND | LOCK_EX) === false) {
        http_response_code(503);
        exit('FoodRescue Simple could not write the homepage log.');
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

// The frontend remains plain HTML rather than PHP templates.
readfile(__DIR__ . '/views/home.html');
