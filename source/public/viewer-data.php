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

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Cross-Origin-Resource-Policy: same-origin');

if (!$authorized) {
    http_response_code(403);
    exit('Authentication required.');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$path = ltrim($_SERVER['PATH_INFO'] ?? '', '/');

if (
    $path === '' ||
    strlen($path) > 1024 ||
    preg_match('/[\x00-\x1f\x7f]/', $path) ||
    str_contains($path, '\\')
) {
    http_response_code(400);
    exit('Invalid asset path.');
}

$parts = explode('/', $path);

foreach ($parts as $part) {
    if ($part === '' || $part === '.' || $part === '..') {
        http_response_code(400);
        exit('Invalid asset path.');
    }
}

$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

$allowed = [
    'm2',
    'skin',
    'blp',
    'anim',
    'dbc'
];

if (!in_array($extension, $allowed, true)) {
    http_response_code(403);
    exit('Asset type not permitted.');
}

$url = 'http://127.0.0.1:8090/data/' .
       implode('/', array_map('rawurlencode', $parts));

if (array_key_exists('exists', $_GET)) {
    $url .= '?exists';
}

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_NOBODY => $method === 'HEAD',
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_PROXY => '',
    CURLOPT_HEADERFUNCTION => static function ($ch, $line) {
        $length = strlen($line);

        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $m)) {
            http_response_code((int)$m[1]);
        } elseif (preg_match(
            '/^(Content-Type|Content-Length):\s*(.+)$/i',
            trim($line),
            $m
        )) {
            header($m[1] . ': ' . $m[2]);
        }

        return $length;
    },
    CURLOPT_WRITEFUNCTION => static function ($ch, $data) {
        echo $data;
        return strlen($data);
    }
]);

if (curl_exec($ch) === false) {
    error_log('Creature viewer gateway: ' . curl_error($ch));

    if (!headers_sent()) {
        http_response_code(502);
    }
}

curl_close($ch);
