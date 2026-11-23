<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Actors\Actor;

interface BookingEventMustBeFinishable
{
    public function handle(Actor $actor, int $bookingId): void;
}
