<?php

namespace App\Exceptions;

use RuntimeException;

class SourceException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'VALIDATION_FAILED',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
