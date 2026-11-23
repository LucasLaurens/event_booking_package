<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

interface EventMustBeUpdatable
{
    public function handle(EventUpdatingInput $input): EventResponse;
}
