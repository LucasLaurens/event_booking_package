<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;

interface EventBookingRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void;
}
