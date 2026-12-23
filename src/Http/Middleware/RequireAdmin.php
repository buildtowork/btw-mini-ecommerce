<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Http\Middleware;

use Btw\Ecommerce\Service\AuthService;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;

final class RequireAdmin implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request): ?Response
    {
        if ($this->auth->check()) {
            return null;
        }
        Session::flash('error', 'Silakan masuk terlebih dahulu untuk membuka halaman admin.');

        return Response::redirect('/admin/login');
    }
}
