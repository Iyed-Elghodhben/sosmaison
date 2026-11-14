<?php

namespace App\Modules\Marketplace\Exceptions;

use Exception;

/**
 * Thrown for any invalid mission/quote/review state transition
 * (e.g. accepting an already-assigned mission, submitting a second review).
 * Rendered as a JSON error response by App\Exceptions\Handler.
 */
class MissionStateException extends Exception
{
    public function __construct(string $message, private int $httpCode = 409)
    {
        parent::__construct($message);
    }

    public function httpCode(): int
    {
        return $this->httpCode;
    }
}
