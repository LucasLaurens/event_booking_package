<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use DateTimeImmutable;

/**
 * Where the use cases read the current time, so no rule depends on a global clock.
 *
 * @internal
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
