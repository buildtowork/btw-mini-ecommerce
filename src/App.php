<?php

declare(strict_types=1);

namespace Btw\Ecommerce;

use Btw\Ecommerce\Database\Connection;
use Btw\Ecommerce\Http\HttpClient;
use Btw\Ecommerce\Http\Router;
use Btw\Ecommerce\Service\AuthService;
use Btw\Ecommerce\Service\CartService;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Container;
use Btw\Ecommerce\Support\Csrf;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Logger;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\View;
use PDO;
use Throwable;

/**
 * Web application kernel: builds services, shares view data and dispatches routes.
 */
final class App
{
    private readonly Container $container;
    private readonly View $view;

    public function __construct()
    {
        $container = new Container();
        $this->container = $container;

        $container->factory(PDO::class, static fn (): PDO => Connection::create((array) Config::get('db', [])));
        $container->factory(HttpClient::class, static fn (): HttpClient => new HttpClient());

        $this->view = $container->get(View::class);
    }

    public function run(Request $request): void
    {
        $container = $this->container;
        $container->instance(Request::class, $request);
        Session::start();

        $shared = [
            'appName' => (string) Config::get('app.name', 'BTW Mini Ecommerce'),
            'appUrl' => (string) Config::get('app.url', ''),
            'currentPath' => $request->path,
            'csrfToken' => Csrf::token(),
            'flashes' => Session::flashes(),
            'cartCount' => 0,
            'adminUser' => null,
        ];
        try {
            $shared['cartCount'] = $container->get(CartService::class)->count();
            $shared['adminUser'] = $container->get(AuthService::class)->user();
        } catch (Throwable $e) {
            // The real error (for example database outage) is raised again by the controller.
            Logger::warning('Shared view data unavailable', ['error' => $e->getMessage()]);
        }
        $this->view->share($shared);

        $router = new Router($container);
        $registerRoutes = require BASE_PATH . '/routes/web.php';
        $registerRoutes($router, $container);

        try {
            $response = $router->dispatch($request);
        } catch (HttpException $e) {
            $status = $e->status();
            if ($request->expectsJson()) {
                $response = Response::json(['ok' => false, 'message' => $e->getMessage()], $status);
            } else {
                $titles = [
                    400 => 'Permintaan tidak valid',
                    403 => 'Akses ditolak',
                    404 => 'Halaman tidak ditemukan',
                    405 => 'Metode tidak diizinkan',
                    419 => 'Sesi kedaluwarsa',
                    429 => 'Terlalu banyak permintaan',
                ];
                $response = Response::html($this->view->render('errors/error', [
                    'title' => $titles[$status] ?? 'Terjadi kesalahan',
                    'status' => $status,
                    'message' => $e->getMessage(),
                ]), $status);
            }
        }

        $response->send();
    }
}
