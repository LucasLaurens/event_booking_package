<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Store;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

interface EventMustBeStorable
{
    public function handle(UserActor $owner, EventStoringInput $input): EventResponse;
}
