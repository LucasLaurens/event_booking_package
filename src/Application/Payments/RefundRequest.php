<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Payments;

/**
 * What the provider needs to hand money back. `refundId` is the idempotency key: a retry is a new
 * refund with a new id, while a request sent again for the same refund keeps it.
 */
final readonly class RefundRequest
{
    public function __construct(
        public string $refundId,
        public string $paymentReference,
        public int $amountCents,
        public string $currency,
    ) {
    }
}
