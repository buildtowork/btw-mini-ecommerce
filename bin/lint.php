<?php

declare(strict_types=1);

/**
 * Run `php -l` (syntax check) on every PHP file in the repository.
 *
 *   php bin/lint.php
 *
 * Exit code 0 when every file passes.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);
$skipPrefixes = ['.git/', 'vendor/', '.freebuff/', 'storage/', 'public/uploads/'];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($iterator as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    $relative = str_replace('\\', '/', substr($path, strlen(str_replace('\\', '/', $root)) + 1));
    foreach ($skipPrefixes as $prefix) {
        if (str_starts_with($relative, $prefix)) {
            continue 2;
        }
    }
    if (strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $files[] = [$path, $relative];
}
usort($files, static fn (array $a, array $b): int => strcmp($a[1], $b[1]));

$failed = 0;
foreach ($files as [$path, $relative]) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);
    if ($exitCode !== 0) {
        $failed++;
        echo 'FAIL ' . $relative . "\n" . implode("\n", $output) . "\n";
    }
}

echo 'PHP ' . PHP_VERSION . ' syntax check: ' . count($files) . ' file(s) checked, ' . $failed . " failed.\n";
exit($failed === 0 ? 0 : 1);
