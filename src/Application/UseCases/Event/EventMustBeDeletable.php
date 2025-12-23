<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

interface EventMustBeDeletable
{
    public function handle(EventDeletingInput $input): void;
}
