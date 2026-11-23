<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventNotBookable extends EventBookingException
{
    public static function becauseNotPublished(int $eventId): self
    {
        return new self(sprintf('Event #%d is not open for booking: it is not published.', $eventId));
    }
}
