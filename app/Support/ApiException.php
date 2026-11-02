<?php

namespace App\Support;

use RuntimeException;

/**
 * A business-rule failure with an HTTP status and a stable error code.
 */
class ApiException extends RuntimeException
{
    public function __construct(public readonly ErrorCode $errorCode, public readonly int $status = 422, string $message = '')
    {
        parent::__construct($message ?: $errorCode->value);
    }
}
