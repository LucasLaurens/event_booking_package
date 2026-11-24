<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, EventGateway, TransactionRunner};

final readonly class PublishEventAction implements EventMustBePublishable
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
        $event = $this->transactionRunner->run(function () use ($owner, $eventId): Event {
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->publish($owner, $this->clock->now());

            $this->eventGateway->save($event);

            return $event;
        });

        $this->domainEventDispatcher->dispatch(...$event->releaseEvents());
    }
}
