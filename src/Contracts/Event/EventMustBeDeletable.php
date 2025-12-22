<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Contracts\Event;

use LucasLaurens\EventBooking\Dto\ActionInput;
use LucasLaurens\EventBooking\Dto\Event\EventDeletingInput;

interface EventMustBeDeletable
{
    /** @param EventDeletingInput $input */
    public function handle(ActionInput $input): void;
}
