<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\States\Booking\BookingState;

final readonly class BookingStateInput
{
    public function __construct(
        public BookingState $state
    ) {
    }
}
