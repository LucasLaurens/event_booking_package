<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;

interface BookingEventMustBeFinishable
{
    public function handle(EventSchedulingInput $scheduleInput): void;
}
