<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

class BookingCancelledState extends BookingState
{
    public static string $name = 'cancelled';
}
