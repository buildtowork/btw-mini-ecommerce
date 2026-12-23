<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

/**
 * File logger for `storage/logs/app-YYYY-MM-DD.log`.
 * Falls back to PHP's error_log when the folder is not writable.
 */
final class Logger
{
    /**
     * @param array<string, mixed> $context
     */
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function write(string $level, string $message, array $context): void
    {
        $dir = (string) Config::get('storage.logs', BASE_PATH . '/storage/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $line = sprintf('[%s] %s: %s', date('Y-m-d H:i:s'), $level, $message);
        if ($context !== []) {
            $encoded = json_encode(
                $context,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
            );
            $line .= ' ' . ($encoded === false ? '{}' : $encoded);
        }

        $file = $dir . '/app-' . date('Y-m-d') . '.log';
        $written = @file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        if ($written === false) {
            error_log($line);
        }
    }
}
