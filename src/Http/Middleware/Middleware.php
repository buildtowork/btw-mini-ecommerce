<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Http\Middleware;

use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;

/**
 * Middleware may return a Response to stop the request, or null to continue.
 */
interface Middleware
{
    public function handle(Request $request): ?Response;
}
