<?php

declare(strict_types=1);

use Btw\Ecommerce\Database\Connection;
use Btw\Ecommerce\Database\Migrator;
use Btw\Ecommerce\Support\Config;

/**
 * Pre-deploy readiness check for PHP 8.5, extensions, permissions, config and database.
 *
 *   php bin/check-php.php
 *
 * Exit code 0 when there is no FAIL (warnings are allowed).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$fails = 0;
$warns = 0;
$check = static function (string $label, bool $ok, string $detail = '', bool $warningOnly = false) use (&$fails, &$warns): void {
    if ($ok) {
        $tag = 'OK  ';
    } elseif ($warningOnly) {
        $tag = 'WARN';
        $warns++;
    } else {
        $tag = 'FAIL';
        $fails++;
    }
    echo '[' . $tag . '] ' . $label . ($detail !== '' ? ' - ' . $detail : '') . "\n";
};

echo "BTW Mini Ecommerce - PHP readiness check\n";
echo str_repeat('-', 60) . "\n";

// 1. PHP runtime
$check('PHP >= 8.5', version_compare(PHP_VERSION, '8.5.0', '>='), 'active: ' . PHP_VERSION . ' (' . PHP_SAPI . ')');

// 2. Required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'curl', 'openssl', 'mbstring', 'fileinfo', 'json', 'xml', 'zip', 'intl'];
foreach ($requiredExtensions as $extension) {
    $check('Extension ' . $extension, extension_loaded($extension), extension_loaded($extension) ? 'loaded' : 'missing');
}
$hasImage = extension_loaded('gd') || extension_loaded('imagick');
$check('Extension gd or imagick', $hasImage, $hasImage ? (extension_loaded('gd') ? 'gd loaded' : 'imagick loaded') : 'missing', true);

// 3. Error handling in production
$env = (string) Config::get('app.env', 'production');
$debug = (bool) Config::get('app.debug', false);
$displayErrors = strtolower((string) ini_get('display_errors'));
$check('display_errors is Off', $env !== 'production' || in_array($displayErrors, ['', '0', 'off', 'stderr'], true), 'current: ' . ($displayErrors === '' ? '(off)' : $displayErrors));
$check('APP_DEBUG is Off in production', $env !== 'production' || !$debug, 'APP_ENV=' . $env . ', APP_DEBUG=' . ($debug ? 'true' : 'false'));
$check('log_errors is On', (bool) ini_get('log_errors'), 'current: ' . ((bool) ini_get('log_errors') ? 'On' : 'Off'));

// 4. Application configuration
$appUrl = (string) Config::get('app.url', '');
$check('APP_URL uses HTTPS', $env !== 'production' || str_starts_with($appUrl, 'https://'), $appUrl !== '' ? $appUrl : '(empty)', true);
$sessionSecure = (bool) Config::get('session.secure', true);
$check('SESSION_SECURE is On in production', $env !== 'production' || $sessionSecure, 'current: ' . ($sessionSecure ? 'true' : 'false'), true);

// 5. Writable folders
foreach ([
    'storage/logs' => (string) Config::get('storage.logs'),
    'storage/sessions' => (string) Config::get('session.path'),
    'storage/cache' => (string) Config::get('storage.cache'),
    'public/uploads' => (string) Config::get('upload.dir'),
] as $label => $dir) {
    $exists = is_dir($dir);
    $writable = $exists && is_writable($dir);
    $check('Folder writable: ' . $label, $writable, $exists ? 'ok' : 'missing');
}

// 6. .env presence
$check('.env file present', is_file(BASE_PATH . '/.env'), is_file(BASE_PATH . '/.env') ? 'found' : 'copy .env.example to .env', true);

// 7. Provider configuration (warnings only)
$check('DOKU configured', trim((string) Config::get('doku.client_id')) !== '' && trim((string) Config::get('doku.secret_key')) !== '', 'DOKU_CLIENT_ID / DOKU_SECRET_KEY', true);
$check('RajaOngkir configured', trim((string) Config::get('rajaongkir.api_key')) !== '' && trim((string) Config::get('rajaongkir.origin')) !== '', 'RAJAONGKIR_API_KEY / RAJAONGKIR_ORIGIN', true);

// 8. Database connection and migrations
try {
    $pdo = Connection::create((array) Config::get('db', []));
    $check('Database connection', true, (string) Config::get('db.database') . ' @ ' . (string) Config::get('db.host'));
    $migrator = new Migrator($pdo, BASE_PATH . '/database/migrations');
    $pending = $migrator->pending();
    $check('Database migrations', $pending === [], $pending === [] ? 'up to date' : count($pending) . ' pending - run: php bin/migrate.php', true);
} catch (Throwable $e) {
    $check('Database connection', false, $e->getMessage());
}

echo str_repeat('-', 60) . "\n";
echo 'Result: ' . ($fails === 0 ? 'PASS' : 'FAIL') . ' (' . $fails . ' failed, ' . $warns . " warning(s))\n";
exit($fails === 0 ? 0 : 1);
