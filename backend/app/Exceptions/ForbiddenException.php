<?php

namespace App\Exceptions;

class ForbiddenException extends BusinessException
{
    public function __construct(
        string $message = 'You do not have permission to perform this action.',
        string $errorCode = 'FORBIDDEN',
        array $errors = [],
        array $meta = [],
    ) {
        parent::__construct($message, $errorCode, 403, $errors, $meta);
    }
}
