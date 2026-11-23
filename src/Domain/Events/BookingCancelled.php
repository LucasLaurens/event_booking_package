<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Events;

/**
 * A booking will not be honoured; the host refunds refundDueCents to the participant.
 */
final readonly class BookingCancelled implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
        public int $userId,
        public int $refundDueCents,
        public string $reason,
    ) {
    }
}
