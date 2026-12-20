<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
declare(strict_types=1);

session_name('QUESTSTUDIOSESSID');
session_set_cookie_params([
    'path' => '/creationstudio/',
    'httponly' => true,
    'secure' => true,
    'samesite' => 'Strict'
]);

session_start();

$authorized = !empty($_SESSION['admin']);

session_write_close();

if (!$authorized) {
    http_response_code(403);
    exit('Please log into Content Studio first.');
}

header('Cache-Control: private, no-store');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: frame-ancestors 'self'");

$file = __DIR__ . '/item-viewer/index.html';

if (!is_file($file)) {
    http_response_code(503);
    exit('Creature preview has not been built.');
}

readfile($file);
