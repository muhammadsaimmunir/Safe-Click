<?php

namespace App\Modules\Shared\Infrastructure;

use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Production clock backed by the server's UTC system clock.
 */
final class UtcServerClock implements ServerClockInterface
{
    public function nowUtc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
