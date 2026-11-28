<?php

declare(strict_types=1);

// Dev-only router for PHP's built-in server:
//   php -S localhost:9980 -t public dev-router.php
// It sends no-store headers for every response (including JS/CSS) so the SPA
// picks up each new build without a hard reload. Apache never loads this file;
// production caching is governed by public/.htaccess.

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDir = realpath(__DIR__ . '/public');
$file = realpath(__DIR__ . '/public' . $path);

// Keep the router inside the document root.
if ($file === false || $publicDir === false || strpos($file, $publicDir . DIRECTORY_SEPARATOR) !== 0) {
    $file = null;
}

// PHP entry point, API and the public site go through Slim.
if ($path === '/api' || strpos($path, '/api/') === 0 || preg_match('#^/site(/|$)#', $path)
    || ($file !== null && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'php')
) {
    require __DIR__ . '/public/index.php';
    return true;
}

// Static files are read here because PHP's built-in server drops router
// headers when the router returns false.
if ($file !== null && is_file($file)) {
    $mimes = [
        'js' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'html' => 'text/html; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'txt' => 'text/plain; charset=utf-8',
        'md' => 'text/markdown; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'pdf' => 'application/pdf',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
    ];
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    header('Content-Type: ' . ($mimes[$extension] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($file));
    readfile($file);
    return true;
}

// SPA history-mode fallback.
require __DIR__ . '/public/index.html';
return true;
