<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class ScheduleInPast extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d cannot be scheduled in the past.', $eventId));
    }

    public static function forNewEvent(): self
    {
        return new self('An event cannot be scheduled in the past.');
    }
}
