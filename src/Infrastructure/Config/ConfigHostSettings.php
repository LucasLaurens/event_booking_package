<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Config;

use Illuminate\Contracts\Config\Repository;
use LucasLaurens\EventBooking\Application\Ports\HostSettings;

final readonly class ConfigHostSettings implements HostSettings
{
    public function __construct(
        private Repository $config,
    ) {
    }

    public function resolveDefaultCancellationWindowHours(): int
    {
        /** @var int $hours */
        $hours = $this->config->get('event-booking.cancellation_window_hours');

        return $hours;
    }

    public function resolveDefaultPendingExpiryHours(): int
    {
        /** @var int $hours */
        $hours = $this->config->get('event-booking.pending_expiry_hours');

        return $hours;
    }

    public function resolveCurrency(): string
    {
        /** @var string $currency */
        $currency = $this->config->get('event-booking.currency');

        return $currency;
    }
}
