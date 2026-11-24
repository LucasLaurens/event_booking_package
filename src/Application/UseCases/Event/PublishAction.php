<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Events\EventPublished;
use LucasLaurens\EventBooking\Application\Ports\{Clock, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

final readonly class PublishAction implements EventStateMustBeMutable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, int $eventId): void
    {
        $this->transactionRunner->run(function () use ($owner, $eventId): void {
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->publish($owner, $this->clock->now());

            $this->eventGateway->save($event);
        });

        $this->domainEventDispatcher->dispatch(new EventPublished($eventId));
    }
}
