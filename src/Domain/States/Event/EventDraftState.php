<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Event;

class EventDraftState extends EventState
{
    public static string $name = 'draft';
}
