<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, EventGateway, TransactionRunner};

final readonly class UpdateAction implements EventMustBeUpdatable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, EventUpdatingInput $input): EventResponse
    {
        $revised = $this->transactionRunner->run(function () use ($owner, $input): Event {
            $revised = $this->eventGateway->findForUpdate($input->id)->revise($owner, $input->toDetails(), $this->clock->now());
            $this->eventGateway->save($revised);

            return $revised;
        });

        $this->domainEventDispatcher->dispatch(...$revised->releaseEvents());

        return EventResponse::fromEntity($revised);
    }
}
