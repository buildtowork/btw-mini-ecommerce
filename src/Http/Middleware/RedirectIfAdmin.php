<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Http\Middleware;

use Btw\Ecommerce\Service\AuthService;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;

final class RedirectIfAdmin implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request): ?Response
    {
        if ($this->auth->check()) {
            return Response::redirect('/admin');
        }

        return null;
    }
}
