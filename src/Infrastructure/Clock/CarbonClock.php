<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Clock;

use DateTimeImmutable;
use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Application\Ports\Clock;

/**
 * The host's clock, through Carbon so `Carbon::setTestNow()` keeps working in the host's tests.
 */
final readonly class CarbonClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return CarbonImmutable::now();
    }
}
