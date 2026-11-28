<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;

/**
 * The package stored a refund and asks the provider for it: show the refund in progress.
 */
final readonly class RefundRequested implements DomainEvent
{
    public function __construct(
        public string $refundId,
        public int $bookingId,
        public int $eventId,
        public int $amountCents,
        public string $currency,
        public RefundCause $cause,
    ) {
    }
}
