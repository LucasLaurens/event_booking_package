<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;

interface EventBookingMustBeStorable
{
    public function handle(UserActor $participant, int $eventId): BookingResponse;
}
