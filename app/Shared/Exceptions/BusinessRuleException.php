<?php

namespace App\Shared\Exceptions;

use RuntimeException;

/**
 * A business rule rejected the operation. The message is a safe, user-facing
 * Arabic string; the code is a stable English machine identifier.
 * Rendered centrally in bootstrap/app.php.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, private readonly string $errorCode = 'BUSINESS_RULE_VIOLATION')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
