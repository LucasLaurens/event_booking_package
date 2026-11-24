<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Application\Ports\Clock;

/**
 * A clock stopped at one moment, so a test decides what "now" is.
 */
final readonly class FixedClock implements Clock
{
    public function __construct(
        private DateTimeImmutable $now,
    ) {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
