<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Contracts\Event;

use LucasLaurens\EventBooking\Dto\ActionInput;
use LucasLaurens\EventBooking\Contracts\MustBeActionable;
use LucasLaurens\EventBooking\Dto\Event\EventStoringInput;

interface EventMustBeStorable extends MustBeActionable
{
    /** @param EventStoringInput $input */
    public function handle(ActionInput $input): void;
}
