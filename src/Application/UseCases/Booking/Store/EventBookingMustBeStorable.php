<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;

interface EventBookingMustBeStorable
{
    public function handle(EventBookingStoringInput $input): BookingResponse;
}
