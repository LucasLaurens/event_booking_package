<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\EventBooking;

class DecrementRemainingForEvent
{
    public function handle(EventBooking $event): void
    {
        $event->targetedEvent->decrement('remaining');
    }
}
