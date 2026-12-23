<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller\Admin;

use Btw\Ecommerce\Service\DokuService;
use Btw\Ecommerce\Service\RajaOngkirService;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Logger;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\View;
use PDO;
use Throwable;

final class SettingsController
{
    public function __construct(
        private readonly DokuService $doku,
        private readonly RajaOngkirService $shipping,
        private readonly PDO $pdo,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $migrations = [];
        try {
            $rows = $this->pdo->query('SELECT migration, applied_at FROM migrations ORDER BY migration ASC')->fetchAll();
            $migrations = $rows;
        } catch (Throwable $e) {
            Logger::warning('Cannot read migrations table', ['error' => $e->getMessage()]);
        }

        $required = ['pdo', 'pdo_mysql', 'curl', 'openssl', 'mbstring', 'fileinfo', 'json', 'xml', 'zip', 'intl'];
        $extensions = [];
        foreach ($required as $extension) {
            $extensions[$extension] = extension_loaded($extension);
        }
        $extensions['gd'] = extension_loaded('gd');
        $extensions['imagick'] = extension_loaded('imagick');

        return Response::html($this->view->render('admin/settings/index', [
            'title' => 'Pengaturan & Status Sistem',
            'dokuConfigured' => $this->doku->configured(),
            'dokuBaseUrl' => (string) Config::get('doku.base_url'),
            'dokuClientIdMasked' => $this->mask((string) Config::get('doku.client_id')),
            'dokuDueDate' => (int) Config::get('doku.payment_due_date'),
            'shippingConfigured' => $this->shipping->configured(),
            'shippingBaseUrl' => (string) Config::get('rajaongkir.base_url'),
            'shippingOrigin' => (string) Config::get('rajaongkir.origin'),
            'shippingCouriers' => (array) Config::get('rajaongkir.couriers', []),
            'fallbackEnabled' => $this->shipping->fallbackEnabled(),
            'fallbackCost' => (int) Config::get('rajaongkir.fallback_cost'),
            'phpVersion' => PHP_VERSION,
            'appEnv' => (string) Config::get('app.env'),
            'appDebug' => (bool) Config::get('app.debug'),
            'appUrl' => (string) Config::get('app.url'),
            'extensions' => $extensions,
            'migrations' => $migrations,
            'uploadMaxBytes' => (int) Config::get('upload.max_bytes'),
            'serverTime' => date('Y-m-d H:i:s'),
        ], 'layouts/admin'));
    }

    private function mask(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $length = strlen($value);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($value, 0, 3) . str_repeat('*', $length - 6) . substr($value, -3);
    }
}
