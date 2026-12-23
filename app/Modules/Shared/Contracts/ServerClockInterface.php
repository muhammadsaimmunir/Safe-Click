<?php

namespace App\Modules\Shared\Contracts;

use DateTimeImmutable;

/**
 * Authoritative server clock contract ensuring UTC consistency and deterministic testing.
 */
interface ServerClockInterface
{
    /**
     * Return the current server timestamp in UTC.
     */
    public function nowUtc(): DateTimeImmutable;
}
