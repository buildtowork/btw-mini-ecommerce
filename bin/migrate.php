<?php

declare(strict_types=1);

use Btw\Ecommerce\Database\Connection;
use Btw\Ecommerce\Database\Migrator;
use Btw\Ecommerce\Support\Config;

/**
 * Database migration runner.
 *
 *   php bin/migrate.php            apply pending migrations
 *   php bin/migrate.php status     show applied and pending migrations
 *
 * Safe on live data: migrations only use CREATE TABLE IF NOT EXISTS and
 * INSERT IGNORE, and the runner refuses DROP/TRUNCATE/unqualified DELETE.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$command = $argv[1] ?? 'migrate';
if (!in_array($command, ['migrate', 'status'], true)) {
    fwrite(STDERR, "Usage: php bin/migrate.php [migrate|status]\n");
    exit(1);
}

try {
    $pdo = Connection::create((array) Config::get('db', []));
} catch (Throwable $e) {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . "\n");
    fwrite(STDERR, "Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.\n");
    exit(1);
}

$migrator = new Migrator($pdo, BASE_PATH . '/database/migrations');

try {
    if ($command === 'status') {
        $applied = $migrator->applied();
        echo 'Database : ' . (string) Config::get('db.database') . "\n";
        echo 'Server   : ' . (string) Config::get('db.host') . ':' . (int) Config::get('db.port', 3306) . "\n";
        foreach ($migrator->available() as $file) {
            echo (in_array($file, $applied, true) ? '[applied] ' : '[pending] ') . $file . "\n";
        }
        exit(0);
    }

    $appliedNow = $migrator->migrate(static function (string $file): void {
        echo 'Applied: ' . $file . "\n";
    });
    echo $appliedNow === []
        ? "Nothing to migrate. Database is up to date.\n"
        : 'Done. ' . count($appliedNow) . " migration(s) applied.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration error: ' . $e->getMessage() . "\n");
    exit(1);
}
