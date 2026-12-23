<?php

namespace App\Modules\AttemptEngine\Exceptions;

use RuntimeException;

/**
 * Thrown when a student is ineligible to start or resume an examination attempt (BR-01, BR-04).
 */
final class AttemptEligibilityException extends RuntimeException {}
