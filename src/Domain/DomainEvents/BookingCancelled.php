<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * A booking will not be honoured; the host refunds refundDueCents to the participant.
 */
final readonly class BookingCancelled implements DomainEvent
{
    public function __construct(
        public int $bookingId,
        public int $eventId,
        /** Null only if the participant was already forgotten (ADR 0003). */
        public ?int $userId,
        public int $refundDueCents,
        public string $reason,
    ) {
    }
}
