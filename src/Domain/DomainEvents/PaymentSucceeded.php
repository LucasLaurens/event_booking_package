<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * The provider reports the money arrived. Followed by BookingActivated when the booking waited for it.
 */
final readonly class PaymentSucceeded implements DomainEvent
{
    public function __construct(
        public string $paymentId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
        public string $provider,
        public string $providerReference,
    ) {
    }
}
