<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;

/**
 * The provider reports the money went back to the participant.
 */
final readonly class RefundSucceeded implements DomainEvent
{
    public function __construct(
        public string $refundId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
        public RefundCause $cause,
        public string $provider,
        public string $providerReference,
    ) {
    }
}
