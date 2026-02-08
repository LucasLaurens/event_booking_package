<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

final class BookingCancelledState extends BookingState
{
    public static string $name = 'cancelled';
}
