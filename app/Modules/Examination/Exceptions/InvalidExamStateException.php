<?php

namespace App\Modules\Examination\Exceptions;

use RuntimeException;

/**
 * Thrown when an examination mutation or lifecycle transition violates state-machine rules.
 */
final class InvalidExamStateException extends RuntimeException {}
