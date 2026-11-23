<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

final readonly class UpdateAction implements EventMustBeUpdatable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, EventUpdatingInput $input): EventResponse
    {
        return EventResponse::fromEntity(
            $this->transactionRunner->run(function () use ($owner, $input): Event {
                $this->eventGateway->findForUpdate($input->id)->ensureManagedBy($owner);

                return $this->eventGateway->update($input);
            }),
        );
    }
}
