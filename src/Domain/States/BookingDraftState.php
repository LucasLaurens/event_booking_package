<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

final class BookingDraftState extends BookingState
{
    public static string $name = 'draft';
}
