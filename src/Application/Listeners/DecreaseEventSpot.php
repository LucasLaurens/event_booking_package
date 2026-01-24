<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\EventBooking;

class DecreaseEventSpot
{
    public function handle(EventBooking $event): void
    {
        $event->targetedEvent->decrement('remaining');
    }
}
