<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

/**
 * Hardened session wrapper with flash messages.
 */
final class Session
{
    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $savePath = (string) Config::get('session.path', '');
        if ($savePath !== '' && is_dir($savePath) && is_writable($savePath)) {
            session_save_path($savePath);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', '7200');

        $secure = (bool) Config::get('session.secure', true) && self::isHttps();
        session_name((string) Config::get('session.name', 'btw_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[$key] = $value;
        }
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION['_flashes'][$type][] = $message;
    }

    /**
     * Return and clear all flash messages.
     *
     * @return array<string, list<string>>
     */
    public static function flashes(): array
    {
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        if (!is_array($flashes)) {
            return [];
        }

        $result = [];
        foreach ($flashes as $type => $messages) {
            if (!is_string($type) || !is_array($messages)) {
                continue;
            }
            $clean = [];
            foreach ($messages as $message) {
                if (is_string($message) && $message !== '') {
                    $clean[] = $message;
                }
            }
            if ($clean !== []) {
                $result[$type] = $clean;
            }
        }

        return $result;
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        session_destroy();
    }

    public static function isHttps(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        $forwarded = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';

        return is_string($forwarded) && strtolower($forwarded) === 'https';
    }
}
