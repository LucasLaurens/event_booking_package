<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class AlreadyBooked extends EventBookingException
{
    public static function forEvent(int $eventId, int $userId): self
    {
        return new self(sprintf('User #%d already holds an open booking on event #%d.', $userId, $eventId));
    }
}
