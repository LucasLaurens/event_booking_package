<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Store;

use Carbon\CarbonInterface;

final readonly class EventStoringInput
{
    public function __construct(
        public string $name,
        public CarbonInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $threshold,
        public int $remaining,
        public string $description = '',
        public string $location = '',
        /** Hours before the event during which a participant who cancels is not refunded; null keeps the host's default. */
        public ?int $cancellationWindowHours = null,
    ) {
    }
}
