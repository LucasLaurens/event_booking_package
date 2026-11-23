<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class PriceFrozen extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d already has bookings: its price and deposit can no longer change.', $eventId));
    }
}
