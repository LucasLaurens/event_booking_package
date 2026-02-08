<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Event;

class EventDoneState extends EventState
{
    public static string $name = 'done';
}
