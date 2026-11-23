<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class DepositMismatch extends EventBookingException
{
    public static function forEvent(int $eventId, int $deposit, int $paid): self
    {
        return new self(sprintf('Event #%d expects a deposit of %d, %d was paid.', $eventId, $deposit, $paid));
    }
}
