<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * An event became visible and bookable.
 */
final readonly class EventPublished implements DomainEvent
{
    public function __construct(
        public int $eventId,
    ) {
    }
}
