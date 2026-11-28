<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * Only a succeeded payment brought money, so only a succeeded payment is refunded.
 */
final class PaymentNotRefundable extends EventBookingException
{
    public static function withStatus(string $paymentId, string $status): self
    {
        return new self(sprintf('Payment %s is %s, not succeeded.', $paymentId, $status));
    }
}
