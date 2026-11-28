<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventNotFound extends EventBookingException
{
    public static function withId(int $eventId): self
    {
        return new self(sprintf('No event #%d.', $eventId));
    }
}
