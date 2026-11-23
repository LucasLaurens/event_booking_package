<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;

final readonly class CancelAction implements BookingStateMustBeMutable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(BookingStateInput $input): void
    {
        $this->transactionRunner->run(fn () => $this->bookingGateway->cancel($input));
    }
}
