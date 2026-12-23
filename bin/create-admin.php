<?php

declare(strict_types=1);

use Btw\Ecommerce\Database\Connection;
use Btw\Ecommerce\Repository\AdminUserRepository;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Env;

/**
 * Create or reset an admin account.
 *
 *   php bin/create-admin.php <email> <password> [name]
 *   php bin/create-admin.php                 (uses ADMIN_EMAIL and ADMIN_PASSWORD from .env)
 *
 * Password must be at least 10 characters. After creating the first admin,
 * remove ADMIN_EMAIL and ADMIN_PASSWORD from `.env`.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$email = strtolower(trim((string) ($argv[1] ?? Env::get('ADMIN_EMAIL', ''))));
$password = (string) ($argv[2] ?? Env::get('ADMIN_PASSWORD', ''));
$name = trim((string) ($argv[3] ?? 'Administrator'));

if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage: php bin/create-admin.php <email> <password> [name]\n");
    fwrite(STDERR, "   or: fill ADMIN_EMAIL and ADMIN_PASSWORD in .env, then run: php bin/create-admin.php\n");
    exit(1);
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 150) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}
if (mb_strlen($password) < 10 || mb_strlen($password) > 200) {
    fwrite(STDERR, "Password must be 10-200 characters long.\n");
    exit(1);
}
if ($name === '') {
    $name = 'Administrator';
}

try {
    $pdo = Connection::create((array) Config::get('db', []));
    $users = new AdminUserRepository($pdo);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $existing = $users->findByEmail($email);
    if ($existing !== null) {
        $users->updatePassword((int) $existing['id'], $hash);
        echo 'Admin password updated for ' . $email . ".\n";
    } else {
        $users->create(mb_substr($name, 0, 100), $email, $hash);
        echo 'Admin created: ' . $email . "\n";
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
    exit(1);
}
