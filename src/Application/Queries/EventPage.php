<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Queries;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

final readonly class EventPage
{
    /**
     * @param list<EventResponse> $events
     */
    public function __construct(
        public array $events,
        public int $page,
        public int $perPage,
        public int $total,
    ) {
    }
}
