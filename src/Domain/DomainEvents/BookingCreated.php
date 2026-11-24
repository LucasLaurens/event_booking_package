<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * A participant booked an event.
 */
final readonly class BookingCreated implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
        public int $userId,
    ) {
    }
}
