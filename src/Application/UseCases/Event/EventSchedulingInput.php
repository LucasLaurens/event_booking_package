<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Carbon\Carbon;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingState;

final readonly class EventSchedulingInput
{
    public function __construct(
        public BookingState $state,
        public Carbon $scheduledAt,
    ) {
    }
}
