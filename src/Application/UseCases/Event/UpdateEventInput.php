<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use DateTimeImmutable;
use DateTimeInterface;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventDetails, Money};

final readonly class UpdateEventInput
{
    public function __construct(
        public int $id,
        public string $name,
        public DateTimeInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $capacity,
        public int $cancellationWindowHours,
        public int $pendingExpiryHours,
        public string $description = '',
        public string $location = '',
    ) {
    }

    public function toDetails(): EventDetails
    {
        return new EventDetails(
            name: $this->name,
            description: $this->description,
            location: $this->location,
            scheduledAt: DateTimeImmutable::createFromInterface($this->scheduledAt),
            price: Money::ofCents($this->price),
            deposit: Money::ofCents($this->deposit),
            capacity: Capacity::ofSpots($this->capacity),
            cancellationWindowHours: $this->cancellationWindowHours,
            pendingExpiryHours: $this->pendingExpiryHours,
        );
    }
}
