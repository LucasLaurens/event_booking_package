<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingEventMustBeFinishable
};

final readonly class DoneAction implements BookingEventMustBeFinishable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(int $bookingId): void
    {
        $this->transactionRunner->run(fn () => $this->bookingGateway->finish($bookingId));
    }
}
