<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Carbon\CarbonInterface;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventRevision, Money};

final readonly class EventUpdatingInput
{
    public function __construct(
        public int $id,
        public string $name,
        public CarbonInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $threshold,
        public int $cancellationWindowHours,
        public int $pendingExpiryHours,
        public string $description = '',
        public string $location = '',
    ) {
    }

    public function toRevision(): EventRevision
    {
        return new EventRevision(
            name: $this->name,
            description: $this->description,
            location: $this->location,
            scheduledAt: $this->scheduledAt->toDateTimeImmutable(),
            price: Money::ofCents($this->price),
            deposit: Money::ofCents($this->deposit),
            capacity: Capacity::ofSpots($this->threshold),
            cancellationWindowHours: $this->cancellationWindowHours,
            pendingExpiryHours: $this->pendingExpiryHours,
        );
    }
}
