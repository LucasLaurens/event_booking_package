<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * The provider took a payment request; its outcome comes later. Carries no handle, which may hold
 * a secret: only the start action returns it.
 */
final readonly class PaymentStarted implements DomainEvent
{
    public function __construct(
        public string $paymentId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
    ) {
    }
}
