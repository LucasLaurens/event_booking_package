<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Listeners;

use LucasLaurens\EventBooking\Domain\Events\TargetedEvent;

final readonly class DecreaseEventSpot
{
    public function handle(TargetedEvent $event): void
    {
        $event->target->decrement('remaining');
    }
}
