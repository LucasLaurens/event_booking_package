<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

use LucasLaurens\EventBooking\Domain\Enums\BookingStatus;

final class BookingCancelledState extends BookingState
{
    public static function status(): BookingStatus
    {
        return BookingStatus::CANCELLED;
    }
}
