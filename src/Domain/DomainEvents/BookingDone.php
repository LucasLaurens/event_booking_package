<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * The event of a booking has taken place.
 */
final readonly class BookingDone implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
    ) {
    }
}
