<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * An event's day is over; its active bookings are done too.
 */
final readonly class EventDone implements DomainEvent
{
    public function __construct(
        public int $eventId,
    ) {
    }
}
