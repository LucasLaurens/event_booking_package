<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\TargetedBooking;
use LucasLaurens\EventBooking\Domain\Exceptions\DepositMismatch;

final readonly class DecreaseBookingRemaining
{
    public function handle(TargetedBooking $booking): void
    {
        $booking->target->loadMissing('event');

        $event = $booking->target->event;

        if ($booking->target->total > 0 && $booking->target->total !== $event->deposit) {
            throw DepositMismatch::forEvent($event->id, $event->deposit, $booking->target->total);
        }

        $booking->target->remaining = $event->price - $booking->target->total;
    }
}
