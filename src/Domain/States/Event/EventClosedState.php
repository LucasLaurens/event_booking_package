<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Event;

class EventClosedState extends EventState
{
    public static string $name = 'closed';
}
