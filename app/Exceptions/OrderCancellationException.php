<?php

namespace App\Exceptions;

use RuntimeException;

class OrderCancellationException extends RuntimeException
{
    public function __construct(
        string $message = 'This order cannot be cancelled.'
    ) {
        parent::__construct($message);
    }
}