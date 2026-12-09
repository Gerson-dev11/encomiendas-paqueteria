<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 422,
        public readonly string $errorCode = 'DOMAIN_ERROR',
    ) {
        parent::__construct($message, $statusCode);
    }
}
