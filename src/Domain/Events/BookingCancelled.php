<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Events;

/**
 * A booking will not be honoured; the host settles any refund.
 */
final readonly class BookingCancelled implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
    ) {
    }
}
