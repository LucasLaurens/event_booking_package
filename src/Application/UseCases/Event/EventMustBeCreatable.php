<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface EventMustBeCreatable
{
    public function handle(UserActor $owner, CreateEventInput $input): EventResponse;
}
