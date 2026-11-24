<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, EventGateway};

/**
 * Finishes every published event whose day is over: catching up on missed runs, changing nothing twice.
 */
final readonly class FinishDueEventsAction implements DueEventsMustFinish
{
    public function __construct(
        private EventGateway $eventGateway,
        private EventMustBeFinishable $finishEvent,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $system): int
    {
        $dueEventIds = $this->eventGateway->findPublishedEventIdsScheduledBefore($this->clock->now()->setTime(0, 0));

        foreach ($dueEventIds as $eventId) {
            $this->finishEvent->handle($system, $eventId);
        }

        return count($dueEventIds);
    }
}
