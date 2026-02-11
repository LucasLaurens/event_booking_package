<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

interface EventMustBeUpdatable
{
    public function handle(EventUpdatingInput $input): void;
}
