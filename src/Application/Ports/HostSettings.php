<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

/**
 * The defaults a host configured for the package.
 *
 * @internal
 */
interface HostSettings
{
    public function resolveDefaultCancellationWindowHours(): int;

    public function resolveDefaultPendingExpiryHours(): int;
}
