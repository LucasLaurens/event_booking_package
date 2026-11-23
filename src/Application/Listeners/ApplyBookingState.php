<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\TargetedBooking;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;

final readonly class ApplyBookingState
{
    public function handle(TargetedBooking $booking): void
    {
        $booking->target->loadMissing('event');

        if (
            $booking->target->total > 0
            && $booking->target->total === $booking->target->event->deposit
        ) {
            $booking->target->state = new BookingActiveState($booking->target);
        }
    }
}
