<?php

declare(strict_types=1);

/**
 * Global view helpers. Loaded once by the autoloader.
 */

if (!function_exists('e')) {
    /**
     * Escape a value for safe HTML output.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('rupiah')) {
    /**
     * Format an integer rupiah amount, e.g. 89000 -> "Rp 89.000".
     */
    function rupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}

if (!function_exists('order_status_label')) {
    function order_status_label(string $status): string
    {
        return [
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Dibayar',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'failed' => 'Gagal',
        ][$status] ?? ucfirst($status);
    }
}

if (!function_exists('order_status_class')) {
    function order_status_class(string $status): string
    {
        return match ($status) {
            'paid', 'completed' => 'badge-success',
            'processing', 'shipped' => 'badge-info',
            'pending' => 'badge-warning',
            'cancelled', 'failed' => 'badge-danger',
            default => 'badge-neutral',
        };
    }
}
