<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

interface EventMustBeCancellable
{
    public function handle(EventCancellingInput $input): void;
}
