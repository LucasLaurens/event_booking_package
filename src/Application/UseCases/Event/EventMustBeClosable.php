<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface EventMustBeClosable
{
    public function handle(UserActor $owner, int $eventId, string $reason = ''): void;
}
