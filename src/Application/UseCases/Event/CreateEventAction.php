<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{HostSettings, TransactionRunner};

final readonly class CreateEventAction implements EventMustBeCreatable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private HostSettings $hostSettings,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, CreateEventInput $input): EventResponse
    {
        $details = $input->toDetails(
            $this->hostSettings->resolveDefaultCancellationWindowHours(),
            $this->hostSettings->resolveDefaultPendingExpiryHours(),
        );
        $details->ensureScheduledAfter($this->clock->now());

        return EventResponse::fromEntity(
            $this->transactionRunner->run(fn (): Event => $this->eventGateway->create($details, $owner->userId)),
        );
    }
}
