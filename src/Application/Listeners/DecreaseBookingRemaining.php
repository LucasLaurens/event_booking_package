<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use Exception;
use LucasLaurens\EventBooking\Domain\Events\TargetedBooking;

final readonly class DecreaseBookingRemaining
{
    public function handle(TargetedBooking $booking): void
    {
        $booking->target->loadMissing('event');

        // todo: create an application exception
        throw_if(
            $booking->target->total > 0
            && $booking->target->total !== $booking->target->event->deposit,
            new Exception('Event scheduling is passed')
        );

        $booking->target->remaining = $booking->target->event->price - $booking->target->total;
    }
}
