<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Gateways;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;

/**
 * @internal
 */
interface BookingGateway
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): Booking;

    /** @throws Throwable */
    public function cancel(int $bookingId): Booking;

    /** @throws Throwable */
    public function finish(int $bookingId): Booking;
}
