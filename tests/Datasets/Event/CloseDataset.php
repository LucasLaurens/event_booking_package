<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

dataset('close_event_success', [
    'published event' => [
        ['state' => EventPublishedState::$name],
    ],
]);
