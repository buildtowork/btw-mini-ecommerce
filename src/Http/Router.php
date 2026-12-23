<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Http;

use Btw\Ecommerce\Http\Middleware\Middleware;
use Btw\Ecommerce\Support\Container;
use Btw\Ecommerce\Support\Csrf;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use RuntimeException;

/**
 * Small regex router with `{param}` placeholders, middleware and CSRF checks.
 */
final class Router
{
    /**
     * @var list<array{
     *     method: string,
     *     regex: string,
     *     params: list<string>,
     *     handler: array{0: class-string, 1: string},
     *     middleware: list<class-string<Middleware>>,
     *     csrf: bool
     * }>
     */
    private array $routes = [];

    public function __construct(private readonly Container $container)
    {
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string<Middleware>> $middleware
     */
    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware, false);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string<Middleware>> $middleware
     */
    public function post(string $path, array $handler, array $middleware = [], bool $csrf = true): void
    {
        $this->add('POST', $path, $handler, $middleware, $csrf);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string<Middleware>> $middleware
     */
    private function add(string $method, string $path, array $handler, array $middleware, bool $csrf): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $params = [];
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $match) use (&$params): string {
                $params[] = $match[1];

                return '(?P<' . $match[1] . '>[^/]+)';
            },
            $normalized
        );
        if ($regex === null) {
            throw new RuntimeException('Invalid route pattern: ' . $path);
        }

        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
            'middleware' => $middleware,
            'csrf' => $csrf,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $request->path, $matches) !== 1) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            if ($route['csrf'] && !in_array($method, ['GET', 'OPTIONS'], true)) {
                $token = $request->header('X-CSRF-Token');
                if ($token === '') {
                    $candidate = $request->post['_token'] ?? null;
                    $token = is_string($candidate) ? $candidate : '';
                }
                if (!Csrf::verify($token)) {
                    if ($request->expectsJson()) {
                        return Response::json(
                            ['ok' => false, 'message' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'],
                            419
                        );
                    }
                    throw new HttpException(419, 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
                }
            }

            foreach ($route['middleware'] as $middlewareClass) {
                $middleware = $this->container->get($middlewareClass);
                if (!$middleware instanceof Middleware) {
                    throw new RuntimeException('Invalid middleware: ' . $middlewareClass);
                }
                $early = $middleware->handle($request);
                if ($early instanceof Response) {
                    return $early;
                }
            }

            $params = [];
            foreach ($route['params'] as $name) {
                $params[] = rawurldecode((string) ($matches[$name] ?? ''));
            }

            $controller = $this->container->get($route['handler'][0]);
            $response = $controller->{$route['handler'][1]}($request, ...$params);
            if (!$response instanceof Response) {
                throw new RuntimeException('Controller must return a Response: ' . $route['handler'][0]);
            }

            return $response;
        }

        if ($pathMatched) {
            throw new HttpException(405, 'Metode tidak diizinkan untuk alamat ini.');
        }

        throw new HttpException(404, 'Halaman yang Anda cari tidak ditemukan.');
    }
}
