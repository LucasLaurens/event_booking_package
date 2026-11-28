<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class BookingNotFound extends EventBookingException
{
    public static function withId(int $bookingId): self
    {
        return new self(sprintf('No booking #%d.', $bookingId));
    }
}
