<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\BookingEvent;

readonly class DecreaseEventSpot
{
    public function handle(BookingEvent $event): void
    {
        $event->targetedEvent->decrement('remaining');
    }
}
