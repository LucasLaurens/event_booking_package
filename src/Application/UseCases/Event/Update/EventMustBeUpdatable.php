<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

interface EventMustBeUpdatable
{
    public function handle(UserActor $owner, EventUpdatingInput $input): EventResponse;
}
