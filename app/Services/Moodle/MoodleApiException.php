<?php

namespace App\Services\Moodle;

use RuntimeException;
use Throwable;

class MoodleApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'MOODLE_ERROR',
        public readonly int $httpStatus = 502,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
