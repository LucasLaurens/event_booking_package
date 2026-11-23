<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface EventStateMustBeMutable
{
    public function handle(UserActor $owner, int $eventId): void;
}
