<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Contracts;

use LucasLaurens\EventBooking\Dto\ActionInput;

interface MustBeActionable
{
    public function handle(ActionInput $input): void;
}
