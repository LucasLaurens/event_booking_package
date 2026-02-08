<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

interface EventMustBePublishable
{
    public function handle(EventPublishingInput $input): void;
}
