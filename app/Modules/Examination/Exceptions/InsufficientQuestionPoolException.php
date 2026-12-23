<?php

namespace App\Modules\Examination\Exceptions;

use RuntimeException;

/**
 * Thrown whenever a manual reference or randomized pool rule cannot supply the exact required question count.
 */
final class InsufficientQuestionPoolException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $requestedCount = 0,
        public readonly int $availableCount = 0,
    ) {
        parent::__construct($message);
    }
}
