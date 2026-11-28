<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * A booking will not be honoured. A positive refundDueCents is refunded by the package through the payment
 * provider and announced right after with RefundRequested.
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
