<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Store;

use Carbon\CarbonInterface;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventRevision, Money};

final readonly class EventStoringInput
{
    public function __construct(
        public string $name,
        public CarbonInterface $scheduledAt,
        public int $price,
        public int $deposit,
        public int $threshold,
        public string $description = '',
        public string $location = '',
        /** Hours before the event during which a participant who cancels is not refunded; null keeps the host's default. */
        public ?int $cancellationWindowHours = null,
        /** Hours an unpaid booking stays pending; null keeps the host's default. */
        public ?int $pendingExpiryHours = null,
    ) {
    }

    public function toRevision(int $defaultCancellationWindowHours, int $defaultPendingExpiryHours): EventRevision
    {
        return new EventRevision(
            name: $this->name,
            description: $this->description,
            location: $this->location,
            scheduledAt: $this->scheduledAt->toDateTimeImmutable(),
            price: Money::ofCents($this->price),
            deposit: Money::ofCents($this->deposit),
            capacity: Capacity::ofSpots($this->threshold),
            cancellationWindowHours: $this->cancellationWindowHours ?? $defaultCancellationWindowHours,
            pendingExpiryHours: $this->pendingExpiryHours ?? $defaultPendingExpiryHours,
        );
    }
}
