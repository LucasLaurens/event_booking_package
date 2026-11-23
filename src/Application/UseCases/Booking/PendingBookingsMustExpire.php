<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface PendingBookingsMustExpire
{
    /**
     * @return int how many bookings expired
     */
    public function handle(SystemActor $system): int;
}
