<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * The reported refund was not requested by the package: a webhook may acknowledge it and move on.
 */
final class RefundNotFound extends EventBookingException
{
    public static function withId(string $refundId): self
    {
        return new self(sprintf('No refund %s.', $refundId));
    }
}
