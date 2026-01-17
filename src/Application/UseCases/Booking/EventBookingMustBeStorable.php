<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

interface EventBookingMustBeStorable
{
    public function handle(EventBookingStoringInput $input): void;
}
