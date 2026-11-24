<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface EventMustBeBookable
{
    public function handle(UserActor $participant, int $eventId): BookingResponse;
}
