<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

/**
 * Per-session CSRF token. Sent through the `_token` form field or the
 * `X-CSRF-Token` header for AJAX requests.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        $token = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::SESSION_KEY] = $token;
        }

        return $token;
    }

    public static function verify(?string $candidate): bool
    {
        $token = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($token) || $token === '' || !is_string($candidate) || $candidate === '') {
            return false;
        }

        return hash_equals($token, $candidate);
    }
}
