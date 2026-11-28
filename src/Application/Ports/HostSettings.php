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

    /**
     * ISO 4217 code of the currency every amount is counted in.
     */
    public function resolveCurrency(): string;
}
