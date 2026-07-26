<?php

namespace App\Exceptions;

use RuntimeException;

class PaymentException extends RuntimeException
{
    public function __construct(
        string $message = 'Unable to process payment.'
    ) {
        parent::__construct($message);
    }
}