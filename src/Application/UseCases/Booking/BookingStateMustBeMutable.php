<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface BookingStateMustBeMutable
{
    public function handle(UserActor $actor, int $bookingId, string $reason = ''): void;
}
