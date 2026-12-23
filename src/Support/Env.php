<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

/**
 * Minimal, dependency-free `.env` loader.
 * Real server environment variables take precedence over `.env` values.
 */
final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $key = trim($key);
            if ($key === '') {
                continue;
            }
            $value = trim($value);
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                } else {
                    // Strip an inline comment only when it is preceded by whitespace.
                    $commentPos = strpos($value, ' #');
                    if ($commentPos !== false) {
                        $value = rtrim(substr($value, 0, $commentPos));
                    }
                }
            }
            if (self::has($key)) {
                continue;
            }
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_ENV) || getenv($key) !== false;
    }

    public static function get(string $key, string $default = ''): string
    {
        if (array_key_exists($key, $_ENV)) {
            $value = $_ENV[$key];
        } elseif (array_key_exists($key, $_SERVER) && is_string($_SERVER[$key])) {
            $value = $_SERVER[$key];
        } else {
            $value = getenv($key);
        }

        return is_string($value) ? $value : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = strtolower(trim(self::get($key, $default ? 'true' : 'false')));

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $raw = trim(self::get($key, (string) $default));

        return is_numeric($raw) ? (int) $raw : $default;
    }
}
