<?php

declare(strict_types=1);

use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Env;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Logger;

/**
 * Shared bootstrap for web requests and CLI scripts.
 * Sets timezone, error handling and logging before any application code runs.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once __DIR__ . '/autoload.php';

Env::load(BASE_PATH . '/.env');
/** @var array<string, mixed> $config */
$config = require BASE_PATH . '/config/config.php';
Config::load($config);

date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Jakarta'));

$debug = (bool) Config::get('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug && PHP_SAPI !== 'cli' ? '1' : '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

$logDir = (string) Config::get('storage.logs', BASE_PATH . '/storage/logs');
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

// Turn warnings/notices into exceptions so bugs surface during tests.
// Deprecations are logged (never displayed) so they stay visible without breaking requests.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        Logger::warning('Deprecated notice', ['message' => $message, 'location' => $file . ':' . $line]);

        return true;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e) use ($debug): void {
    if ($e instanceof HttpException) {
        Logger::warning('Unhandled HTTP exception', [
            'status' => $e->status(),
            'message' => $e->getMessage(),
            'uri' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ]);
    } else {
        Logger::error('Unhandled exception', [
            'type' => $e::class,
            'message' => $e->getMessage(),
            'location' => $e->getFile() . ':' . $e->getLine(),
        ]);
    }

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    $status = $e instanceof HttpException ? $e->status() : 500;
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $wantsJson = str_starts_with($uri, '/api/') || str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';

    if (!headers_sent()) {
        http_response_code($status);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        $message = $e instanceof HttpException ? $e->getMessage() : 'Terjadi kesalahan pada server.';
        echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    }
    $title = match ($status) {
        404 => 'Halaman tidak ditemukan',
        405 => 'Metode tidak diizinkan',
        419 => 'Sesi kedaluwarsa',
        default => 'Terjadi kesalahan',
    };
    $message = $e instanceof HttpException && $e->getMessage() !== ''
        ? $e->getMessage()
        : 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat lagi.';
    if ($debug && !$e instanceof HttpException) {
        $message .= ' [' . $e->getMessage() . ']';
    }
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'
        . $safeTitle . '</title><link rel="stylesheet" href="/assets/css/app.css"></head><body><main class="error-page"><p class="error-code">'
        . $status . '</p><h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p><p><a class="btn" href="/">Kembali ke beranda</a></p></main></body></html>';
});
