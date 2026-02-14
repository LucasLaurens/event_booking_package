<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

interface BookingStateMustBeMutable
{
    public function handle(BookingStateInput $input): void;
}
