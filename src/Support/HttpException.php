<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

use RuntimeException;

/**
 * Exception that maps directly to an HTTP error status code.
 */
final class HttpException extends RuntimeException
{
    public function __construct(private readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : 'HTTP ' . $status);
    }

    public function status(): int
    {
        return $this->status;
    }
}
