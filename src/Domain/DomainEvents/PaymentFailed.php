<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;

/**
 * A payment will not bring money. Raised during the participant's own request when the provider
 * could not even start it, alongside PaymentProviderUnavailable.
 */
final readonly class PaymentFailed implements DomainEvent
{
    public function __construct(
        public string $paymentId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
        public PaymentFailureReason $reason,
        public string $rawMessage,
        public string $provider,
        /** Null when the provider assigned none. */
        public ?string $providerReference,
    ) {
    }
}
