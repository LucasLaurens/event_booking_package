<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventNotYetPassed extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d cannot be finished before the end of its day.', $eventId));
    }

    public static function forBooking(int $bookingId): self
    {
        return new self(sprintf('Booking #%d cannot be finished before its event has taken place.', $bookingId));
    }
}
