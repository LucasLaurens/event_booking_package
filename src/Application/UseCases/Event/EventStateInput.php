<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\States\Event\EventState;

class EventStateInput
{
    public function __construct(
        public EventState $state
    ) {
    }
}
