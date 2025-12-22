<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Dto\Event;

use LucasLaurens\EventBooking\Models\Event;
use LucasLaurens\EventBooking\Dto\ActionInput;

final class EventDeletingInput extends ActionInput
{
    public function __construct(
        public Event $event
    ) {
    }
}
