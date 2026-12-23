<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

/**
 * Immutable HTTP request snapshot.
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @param array<string, mixed> $files
     * @param array<string, mixed> $cookies
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $server,
        public readonly array $files,
        public readonly array $cookies,
        public readonly string $rawBody,
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $rawBody = file_get_contents('php://input');

        return new self(
            $method,
            $path,
            $_GET,
            $_POST,
            $_SERVER,
            $_FILES,
            $_COOKIE,
            $rawBody === false ? '' : $rawBody
        );
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * Trimmed string value from the POST body.
     */
    public function text(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->post[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && is_numeric(trim($value)) ? (int) trim($value) : $default;
    }

    public function bool(string $key): bool
    {
        $value = $this->post[$key] ?? null;
        if (is_bool($value)) {
            return $value;
        }

        return is_string($value) && in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function queryText(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public function queryInt(string $key, int $default = 0): int
    {
        $value = $this->query[$key] ?? null;

        return is_string($value) && is_numeric(trim($value)) ? (int) trim($value) : $default;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !array_key_exists('error', $file)) {
            return null;
        }

        return $file;
    }

    public function header(string $name, string $default = ''): string
    {
        $normalized = strtoupper(str_replace('-', '_', $name));
        $value = $this->server['HTTP_' . $normalized] ?? $this->server[$normalized] ?? null;

        return is_string($value) ? trim($value) : $default;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function json(): ?array
    {
        $decoded = json_decode($this->rawBody, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function expectsJson(): bool
    {
        if (str_starts_with($this->path, '/api/')) {
            return true;
        }
        if (str_contains(strtolower($this->header('Accept')), 'application/json')) {
            return true;
        }

        return strtolower($this->header('X-Requested-With')) === 'xmlhttprequest';
    }
}
