<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * Pending and succeeded refunds of a payment never exceed what it brought.
 */
final class RefundExceedsPayment extends EventBookingException
{
    public static function forPayment(string $paymentId, int $requestedCents, int $refundableCents): self
    {
        return new self(sprintf('Payment %s cannot refund %d cents, only %d are left.', $paymentId, $requestedCents, $refundableCents));
    }
}
