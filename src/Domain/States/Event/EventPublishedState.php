<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Event;

class EventPublishedState extends EventState
{
    public static string $name = 'published';
}
