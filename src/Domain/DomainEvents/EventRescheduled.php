<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * A published event moved to a new date; its participants should be told.
 */
final readonly class EventRescheduled implements DomainEvent
{
    public function __construct(
        public int $eventId,
    ) {
    }
}
