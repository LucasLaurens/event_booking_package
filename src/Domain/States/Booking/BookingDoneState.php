<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

final class BookingDoneState extends BookingState
{
    public static string $name = 'done';
}
