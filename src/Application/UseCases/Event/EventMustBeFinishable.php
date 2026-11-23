<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Actors\Actor;

interface EventMustBeFinishable
{
    public function handle(Actor $actor, int $eventId): void;
}
