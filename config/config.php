<?php

declare(strict_types=1);

use Btw\Ecommerce\Support\Env;

/**
 * Application configuration. All secrets come from environment variables
 * (`.env` on the server, which is excluded from Git).
 */
return [
    'app' => [
        'name' => Env::get('APP_NAME', 'BTW Mini Ecommerce'),
        'env' => Env::get('APP_ENV', 'production'),
        'debug' => Env::bool('APP_DEBUG', false),
        'url' => rtrim(Env::get('APP_URL', ''), '/'),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    ],
    'db' => [
        'host' => Env::get('DB_HOST', 'localhost'),
        'port' => Env::int('DB_PORT', 3306),
        'database' => Env::get('DB_DATABASE', ''),
        'username' => Env::get('DB_USERNAME', ''),
        'password' => Env::get('DB_PASSWORD', ''),
        'charset' => Env::get('DB_CHARSET', 'utf8mb4'),
    ],
    'session' => [
        'name' => Env::get('SESSION_NAME', 'btw_session'),
        'secure' => Env::bool('SESSION_SECURE', true),
        'path' => BASE_PATH . '/storage/sessions',
    ],
    'doku' => [
        'client_id' => Env::get('DOKU_CLIENT_ID', ''),
        'secret_key' => Env::get('DOKU_SECRET_KEY', ''),
        'base_url' => rtrim(Env::get('DOKU_BASE_URL', 'https://api.doku.com'), '/'),
        'payment_due_date' => Env::int('DOKU_PAYMENT_DUE_DATE', 60),
    ],
    'rajaongkir' => [
        'api_key' => Env::get('RAJAONGKIR_API_KEY', ''),
        'base_url' => rtrim(Env::get('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'), '/'),
        'origin' => Env::get('RAJAONGKIR_ORIGIN', ''),
        'couriers' => array_values(array_filter(
            array_map(
                static fn (string $courier): string => strtolower(trim($courier)),
                explode(':', Env::get('RAJAONGKIR_COURIERS', 'jne:sicepat:pos'))
            ),
            static fn (string $courier): bool => $courier !== ''
        )),
        'fallback_enabled' => Env::bool('SHIPPING_FALLBACK_ENABLED', true),
        'fallback_cost' => Env::int('SHIPPING_FALLBACK_COST', 20000),
    ],
    'upload' => [
        'max_bytes' => Env::int('UPLOAD_MAX_BYTES', 2 * 1024 * 1024),
        'dir' => BASE_PATH . '/public/uploads',
        'allowed' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
    ],
    'storage' => [
        'logs' => BASE_PATH . '/storage/logs',
        'cache' => BASE_PATH . '/storage/cache',
    ],
];
