<?php

declare(strict_types=1);

use Btw\Ecommerce\Controller\Admin\AuthController;
use Btw\Ecommerce\Controller\Admin\DashboardController;
use Btw\Ecommerce\Controller\Admin\OrderController as AdminOrderController;
use Btw\Ecommerce\Controller\Admin\ProductController as AdminProductController;
use Btw\Ecommerce\Controller\Admin\SettingsController;
use Btw\Ecommerce\Controller\ApiController;
use Btw\Ecommerce\Controller\CartController;
use Btw\Ecommerce\Controller\CheckoutController;
use Btw\Ecommerce\Controller\HomeController;
use Btw\Ecommerce\Controller\OrderController;
use Btw\Ecommerce\Controller\PaymentController;
use Btw\Ecommerce\Controller\ProductController;
use Btw\Ecommerce\Http\Middleware\RedirectIfAdmin;
use Btw\Ecommerce\Http\Middleware\RequireAdmin;
use Btw\Ecommerce\Http\Router;
use Btw\Ecommerce\Support\Container;

/**
 * Route table. Handlers are [Controller::class, method]; controllers are
 * auto-wired with their dependencies.
 */
return static function (Router $router, Container $container): void {
    // Storefront
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/products', [ProductController::class, 'index']);
    $router->get('/products/{slug}', [ProductController::class, 'show']);
    $router->get('/cart', [CartController::class, 'index']);
    $router->post('/cart/add', [CartController::class, 'add']);
    $router->post('/cart/update', [CartController::class, 'update']);
    $router->post('/cart/remove', [CartController::class, 'remove']);
    $router->get('/checkout', [CheckoutController::class, 'index']);
    $router->post('/checkout', [CheckoutController::class, 'store']);
    $router->get('/order/{number}', [OrderController::class, 'show']);

    // Payment (DOKU). The notification webhook proves authenticity with its HMAC signature, not CSRF.
    $router->get('/payment/return', [PaymentController::class, 'return']);
    $router->post('/payment/notification', [PaymentController::class, 'notification'], [], false);

    // AJAX API
    $router->get('/api/cart', [ApiController::class, 'cart']);
    $router->get('/api/destinations', [ApiController::class, 'destinations']);
    $router->post('/api/shipping-cost', [ApiController::class, 'shippingCost']);

    // Admin authentication
    $router->get('/admin/login', [AuthController::class, 'showLogin'], [RedirectIfAdmin::class]);
    $router->post('/admin/login', [AuthController::class, 'login'], [RedirectIfAdmin::class]);
    $router->post('/admin/logout', [AuthController::class, 'logout'], [RequireAdmin::class]);

    // Admin area (login required)
    $admin = [RequireAdmin::class];
    $router->get('/admin', [DashboardController::class, 'index'], $admin);
    $router->get('/admin/products', [AdminProductController::class, 'index'], $admin);
    $router->get('/admin/products/create', [AdminProductController::class, 'create'], $admin);
    $router->post('/admin/products', [AdminProductController::class, 'store'], $admin);
    $router->get('/admin/products/{id}/edit', [AdminProductController::class, 'edit'], $admin);
    $router->post('/admin/products/{id}', [AdminProductController::class, 'update'], $admin);
    $router->post('/admin/products/{id}/delete', [AdminProductController::class, 'destroy'], $admin);
    $router->get('/admin/orders', [AdminOrderController::class, 'index'], $admin);
    $router->get('/admin/orders/{id}', [AdminOrderController::class, 'show'], $admin);
    $router->post('/admin/orders/{id}/status', [AdminOrderController::class, 'updateStatus'], $admin);
    $router->get('/admin/settings', [SettingsController::class, 'index'], $admin);
};
