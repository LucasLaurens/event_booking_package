<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventAlreadyPassed extends EventBookingException
{
    public static function forBooking(int $eventId): self
    {
        return new self(sprintf('Event #%d has already taken place and can no longer be booked.', $eventId));
    }
}
