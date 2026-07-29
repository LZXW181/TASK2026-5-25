<?php

namespace App\Exception;

class InsufficientPermissionsException extends \RuntimeException
{
    public function __construct(string $message = 'Insufficient permissions to perform this action.', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
