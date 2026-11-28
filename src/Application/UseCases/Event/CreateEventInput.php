<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use DateTimeImmutable;
use DateTimeInterface;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventDetails, Money};

final readonly class CreateEventInput
{
    public function __construct(
        public string $name,
        public DateTimeInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $capacity,
        public string $description = '',
        public string $location = '',
        /** Hours before the event during which a participant who cancels is not refunded; null keeps the host's default. */
        public ?int $cancellationWindowHours = null,
        /** Hours an unpaid booking stays pending; null keeps the host's default. */
        public ?int $pendingExpiryHours = null,
    ) {
    }

    public function toDetails(int $defaultCancellationWindowHours, int $defaultPendingExpiryHours): EventDetails
    {
        return new EventDetails(
            name: $this->name,
            description: $this->description,
            location: $this->location,
            scheduledAt: DateTimeImmutable::createFromInterface($this->scheduledAt),
            price: Money::ofCents($this->price),
            deposit: Money::ofCents($this->deposit),
            capacity: Capacity::ofSpots($this->capacity),
            cancellationWindowHours: $this->cancellationWindowHours ?? $defaultCancellationWindowHours,
            pendingExpiryHours: $this->pendingExpiryHours ?? $defaultPendingExpiryHours,
        );
    }
}
