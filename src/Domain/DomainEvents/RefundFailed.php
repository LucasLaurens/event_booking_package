<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

use LucasLaurens\EventBooking\Domain\ValueObjects\{RefundCause, RefundFailureReason};

/**
 * The provider reports the refund gave nothing back. The host may retry it.
 */
final readonly class RefundFailed implements DomainEvent
{
    public function __construct(
        public string $refundId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
        public RefundCause $cause,
        public RefundFailureReason $reason,
        public string $rawMessage,
        public string $provider,
        /** Null when the provider assigned none. */
        public ?string $providerReference,
    ) {
    }
}
