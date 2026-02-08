<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Entities\Event;

class EventPublishingInput
{
    public function __construct(
        public Event $event
    ) {
    }
}
