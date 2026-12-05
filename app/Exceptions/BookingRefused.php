<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking that the rules do not allow. The message is written for the
 * member and is shown as-is.
 */
class BookingRefused extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
