<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * The provider already named this payment or refund otherwise: a human must look, nothing is changed.
 */
final class ConflictingProviderReference extends EventBookingException
{
    public static function forPayment(string $paymentId, string $known, string $reported): self
    {
        return new self(sprintf('Payment %s is known to the provider as "%s", not "%s".', $paymentId, $known, $reported));
    }

    public static function forRefund(string $refundId, string $known, string $reported): self
    {
        return new self(sprintf('Refund %s is known to the provider as "%s", not "%s".', $refundId, $known, $reported));
    }
}
