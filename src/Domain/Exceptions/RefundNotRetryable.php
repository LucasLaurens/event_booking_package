<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * Only a failed refund gave nothing back, so only a failed refund is retried.
 */
final class RefundNotRetryable extends EventBookingException
{
    public static function withStatus(string $refundId, string $status): self
    {
        return new self(sprintf('Refund %s is %s, not failed.', $refundId, $status));
    }
}
