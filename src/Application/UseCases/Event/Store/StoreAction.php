<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;

final readonly class StoreAction implements EventMustBeStorable
{
    public function __construct(
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(EventStoringInput $input): void
    {
        $this->transactionRunner->run(fn () => $this->eventGateway->store($input));
    }
}
