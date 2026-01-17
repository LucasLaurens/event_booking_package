<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

use LucasLaurens\EventBooking\Domain\Enums\BookingStatus;

final class BookingDraftState extends BookingState
{
    public static function status(): BookingStatus
    {
        return BookingStatus::DRAFT;
    }
}
