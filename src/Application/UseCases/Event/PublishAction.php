<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Events\EventPublished;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};

final readonly class PublishAction implements EventStateMustBeMutable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(int $eventId): void
    {
        $this->transactionRunner->run(fn () => $this->eventGateway->publish($eventId));
        $this->domainEventDispatcher->dispatch(new EventPublished($eventId));
    }
}
