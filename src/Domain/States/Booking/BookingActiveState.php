<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

final class BookingActiveState extends BookingState
{
    public static string $name = 'active';
}
