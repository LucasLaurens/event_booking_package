<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

interface EventMustBeStorable
{
    public function handle(EventStoringInput $input): void;
}
