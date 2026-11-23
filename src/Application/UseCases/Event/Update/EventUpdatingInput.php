<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Carbon\CarbonInterface;

final readonly class EventUpdatingInput
{
    public function __construct(
        public int $id,
        public string $name,
        public CarbonInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $threshold,
        public int $remaining,
        public int $cancellationWindowHours,
        public string $description = '',
        public string $location = '',
    ) {
    }
}
