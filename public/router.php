<?php

declare(strict_types=1);

/**
 * Router script for PHP's built-in development server:
 *   php -S 127.0.0.1:8080 -t public public/router.php
 *
 * Serves existing static files from `public/` and forwards everything else
 * to the front controller. Apache/LiteSpeed use `.htaccess` instead.
 */

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$publicDir = realpath(__DIR__);
$candidate = realpath(__DIR__ . $requestPath);

if (
    $publicDir !== false
    && $candidate !== false
    && is_file($candidate)
    && str_starts_with($candidate, $publicDir . DIRECTORY_SEPARATOR)
    && pathinfo($candidate, PATHINFO_EXTENSION) !== 'php'
) {
    return false; // Let the built-in server serve the static file.
}

require __DIR__ . '/index.php';
