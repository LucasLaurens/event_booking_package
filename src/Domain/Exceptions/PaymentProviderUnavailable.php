<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

use Throwable;

/**
 * The provider failed to start a payment. The payment is already marked failed; the participant
 * may start a new one.
 */
final class PaymentProviderUnavailable extends EventBookingException
{
    public static function forPayment(string $paymentId, Throwable $providerError): self
    {
        return new self(sprintf('The payment provider could not start payment %s; try again later.', $paymentId), 0, $providerError);
    }
}
