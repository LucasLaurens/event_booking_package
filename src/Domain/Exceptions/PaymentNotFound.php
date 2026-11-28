<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * The reported payment was not started by the package: a webhook may acknowledge it and move on.
 */
final class PaymentNotFound extends EventBookingException
{
    public static function withId(string $paymentId): self
    {
        return new self(sprintf('No payment %s.', $paymentId));
    }

    public static function paidDepositOfBooking(int $bookingId): self
    {
        return new self(sprintf('No succeeded payment for booking #%d.', $bookingId));
    }
}
