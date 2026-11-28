<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Payments;

/**
 * What the provider needs to collect one payment. Send `paymentId` as metadata: the host's webhook
 * reports the outcome with it. It is also the idempotency key, since a new attempt is a new payment.
 */
final readonly class PaymentRequest
{
    public function __construct(
        public string $paymentId,
        public int $amountCents,
        public string $currency,
        public int $bookingId,
        public int $eventId,
    ) {
    }
}
