<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

class BookingPendingState extends BookingState
{
    public static string $name = 'pending';
}
