<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\States\EventStatus;

final readonly class EventResponse
{
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        public string $location,
        public CarbonImmutable $scheduledAt,
        public int $price,
        public int $deposit,
        public int $threshold,
        public int $remaining,
        public EventStatus $state,
        public ?int $ownerId,
        public int $cancellationWindowHours,
        public string $closingReason,
        public int $pendingExpiryHours,
    ) {
    }

    public static function fromEntity(Event $event): self
    {
        return new self(
            id: $event->id,
            name: $event->name,
            description: $event->description,
            location: $event->location,
            scheduledAt: CarbonImmutable::instance($event->scheduledAt),
            price: $event->price->cents,
            deposit: $event->deposit->cents,
            threshold: $event->capacity->spots,
            remaining: $event->getRemainingSpots(),
            state: $event->getStatus(),
            ownerId: $event->ownerId,
            cancellationWindowHours: $event->cancellationWindowHours,
            closingReason: $event->getClosingReason(),
            pendingExpiryHours: $event->pendingExpiryHours,
        );
    }
}
