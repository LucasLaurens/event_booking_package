<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Store;

use Throwable;
use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\{HostSettings, TransactionRunner};

final readonly class StoreAction implements EventMustBeStorable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private HostSettings $hostSettings,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, EventStoringInput $input): EventResponse
    {
        $revision = $input->toRevision(
            $this->hostSettings->resolveDefaultCancellationWindowHours(),
            $this->hostSettings->resolveDefaultPendingExpiryHours(),
        );
        $revision->ensureScheduledAfter(CarbonImmutable::now());

        return EventResponse::fromEntity(
            $this->transactionRunner->run(fn (): Event => $this->eventGateway->create($revision, $owner->userId)),
        );
    }
}
