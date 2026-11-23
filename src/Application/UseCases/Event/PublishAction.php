<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;

final readonly class PublishAction implements EventStateMustBeMutable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(EventStateInput $input): void
    {
        $this->transactionRunner->run(fn () => $this->eventGateway->publish($input));
    }
}
