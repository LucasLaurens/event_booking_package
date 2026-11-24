<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * A booking entitles its participant to attend, its deposit being paid.
 */
final readonly class BookingActivated implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
    ) {
    }
}
