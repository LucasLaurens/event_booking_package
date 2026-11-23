<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use LucasLaurens\EventBooking\Domain\Entities\Event;

final class TargetedEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Event $target,
    ) {
    }
}
