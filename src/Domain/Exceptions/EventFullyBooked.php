<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventFullyBooked extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d has no spot left.', $eventId));
    }
}
