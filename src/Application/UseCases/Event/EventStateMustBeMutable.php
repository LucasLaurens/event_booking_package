<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

interface EventStateMustBeMutable
{
    public function handle(EventStateInput $input): void;
}
