<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Events\EventRescheduled;
use LucasLaurens\EventBooking\Application\Ports\{Clock, EventGateway};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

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
        /** @var array{Event, Event} $versions */
        $versions = $this->transactionRunner->run(function () use ($owner, $input): array {
            $event = $this->eventGateway->findForUpdate($input->id);
            $revised = $event->revise($owner, $input->toDetails(), $this->clock->now());
            $this->eventGateway->save($revised);

            return [$event, $revised];
        });
        [$event, $revised] = $versions;

        if ($revised->hasBeenRescheduledFrom($event)) {
            $this->domainEventDispatcher->dispatch(new EventRescheduled($revised->id));
        }

        return EventResponse::fromEntity($revised);
    }
}
