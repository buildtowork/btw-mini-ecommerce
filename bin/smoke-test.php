<?php

declare(strict_types=1);

use Btw\Ecommerce\Http\HttpClient;

/**
 * Read-only HTTP smoke test for a running deployment.
 *
 *   php bin/smoke-test.php https://me.buildto.work
 *
 * Checks the home page, catalog, admin login, local assets, AJAX endpoint,
 * friendly URLs, error pages and that internal/sensitive paths are blocked.
 * It never creates or changes data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$baseUrl = rtrim((string) ($argv[1] ?? ''), '/');
if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
    fwrite(STDERR, "Usage: php bin/smoke-test.php <base-url>   e.g. https://me.buildto.work\n");
    exit(1);
}

$client = new HttpClient();
$passed = 0;
$failed = 0;

/**
 * @param callable(string, int, array<string, string>, string): bool $assertion
 * @return array{status: int, headers: array<string, string>, body: string}
 */
$request = static function (string $path) use ($client, $baseUrl): array {
    try {
        $response = $client->send('GET', $baseUrl . $path, ['Accept: text/html,application/json', 'User-Agent: btw-mini-ecommerce-smoke-test'], null, 25);

        return ['status' => $response->status, 'headers' => $response->headers, 'body' => $response->body];
    } catch (Throwable $e) {
        return ['status' => 0, 'headers' => [], 'body' => $e->getMessage()];
    }
};

/**
 * @param array{status: int, headers: array<string, string>, body: string} $response
 * @param callable(array{status: int, headers: array<string, string>, body: string}): bool $condition
 */
$test = static function (string $label, array $response, callable $condition, string $detail = '') use (&$passed, &$failed): void {
    $ok = $condition($response);
    if ($ok) {
        $passed++;
        echo '[PASS] ' . $label . "\n";
    } else {
        $failed++;
        echo '[FAIL] ' . $label . ' (HTTP ' . $response['status'] . ($detail !== '' ? ', ' . $detail : '') . ")\n";
    }
};

$noPhpErrors = static function (array $response): bool {
    $body = $response['body'];

    return !preg_match('/Fatal error|Parse error|Uncaught|Deprecated:|Warning:|Notice:|Stack trace/i', $body);
};

echo 'Smoke test: ' . $baseUrl . "\n";
echo str_repeat('-', 60) . "\n";

$home = $request('/');
$test('GET / returns 200', $home, static fn (array $r): bool => $r['status'] === 200);
$test('Home contains app markup and local assets', $home, static fn (array $r): bool => str_contains($r['body'], 'csrf-token') && str_contains($r['body'], '/assets/css/app.css') && str_contains($r['body'], '/assets/js/app.js'));
$test('Home has no PHP errors', $home, $noPhpErrors);
$test('Security header X-Content-Type-Options', $home, static fn (array $r): bool => strtolower($r['headers']['x-content-type-options'] ?? '') === 'nosniff');
$test('Security header X-Frame-Options', $home, static fn (array $r): bool => strtoupper($r['headers']['x-frame-options'] ?? '') === 'DENY');
$test('Security header Content-Security-Policy', $home, static fn (array $r): bool => str_contains($r['headers']['content-security-policy'] ?? '', "default-src 'self'"));

$test('GET /products returns 200', $request('/products'), static fn (array $r): bool => $r['status'] === 200 && $noPhpErrors($r));
$test('GET /cart returns 200', $request('/cart'), static fn (array $r): bool => $r['status'] === 200);
$test('GET /admin/login returns 200', $request('/admin/login'), static fn (array $r): bool => $r['status'] === 200 && str_contains($r['body'], 'name="password"'));
$test('GET /admin redirects to login when not signed in', $request('/admin'), static fn (array $r): bool => in_array($r['status'], [301, 302, 303], true) && str_contains($r['headers']['location'] ?? '', '/admin/login'));
$test('GET /api/cart returns JSON ok', $request('/api/cart'), static function (array $r): bool {
    $json = json_decode($r['body'], true);

    return $r['status'] === 200 && is_array($json) && ($json['ok'] ?? false) === true;
});
$test('GET /robots.txt returns 200', $request('/robots.txt'), static fn (array $r): bool => $r['status'] === 200 && str_contains($r['body'], 'Disallow: /admin'));
$test('GET /assets/css/app.css returns 200', $request('/assets/css/app.css'), static fn (array $r): bool => $r['status'] === 200 && str_contains(strtolower($r['headers']['content-type'] ?? ''), 'css'));
$test('GET /assets/js/app.js returns 200', $request('/assets/js/app.js'), static fn (array $r): bool => $r['status'] === 200 && str_contains(strtolower($r['headers']['content-type'] ?? ''), 'javascript'));
$test('GET /assets/img/logo.svg returns 200', $request('/assets/img/logo.svg'), static fn (array $r): bool => $r['status'] === 200 && str_contains($r['body'], '<svg'));
$test('Unknown URL returns friendly 404', $request('/halaman-yang-tidak-ada-xyz'), static fn (array $r): bool => $r['status'] === 404 && $noPhpErrors($r) && !str_contains($r['body'], 'Stack trace'));

// Follow the first product link from the home page (friendly URL check).
if (preg_match('#href="/products/([a-z0-9\-]+)"#', $home['body'], $match) === 1) {
    $product = $request('/products/' . $match[1]);
    $test('Friendly product URL /products/' . $match[1] . ' returns 200', $product, static fn (array $r): bool => $r['status'] === 200 && $noPhpErrors($r));
} else {
    echo "[SKIP] No published product link found on the home page (friendly product URL not tested)\n";
}

// Internal folders and sensitive files must never be served.
$blockedPaths = [
    '/.env',
    '/.env.example',
    '/.git/config',
    '/composer.json',
    '/README.md',
    '/config/config.php',
    '/src/bootstrap.php',
    '/routes/web.php',
    '/views/layouts/main.php',
    '/database/migrations/2026_12_23_000001_create_core_tables.sql',
    '/storage/logs/',
    '/bin/migrate.php',
    '/public/index.php',
    '/docs/DEPLOYMENT.md',
];
foreach ($blockedPaths as $path) {
    $response = $request($path);
    $hidden = in_array($response['status'], [403, 404], true)
        && !str_contains($response['body'], 'DB_PASSWORD')
        && !str_contains($response['body'], '$config')
        && !str_contains($response['body'], '<?php');
    if ($hidden) {
        $passed++;
        echo '[PASS] Blocked: ' . $path . ' (HTTP ' . $response['status'] . ")\n";
    } else {
        $failed++;
        echo '[FAIL] Exposed or unexpected response: ' . $path . ' (HTTP ' . $response['status'] . ")\n";
    }
}

echo str_repeat('-', 60) . "\n";
echo 'Result: ' . ($failed === 0 ? 'PASS' : 'FAIL') . ' - ' . $passed . ' passed, ' . $failed . " failed.\n";
exit($failed === 0 ? 0 : 1);
