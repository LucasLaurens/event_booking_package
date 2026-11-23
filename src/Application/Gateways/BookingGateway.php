<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Gateways;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;

/**
 * @internal
 */
interface BookingGateway
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void;

    /** @throws Throwable */
    public function cancel(BookingStateInput $input): void;

    /** @throws Throwable */
    public function finish(EventSchedulingInput $schedulingInput): void;
}
