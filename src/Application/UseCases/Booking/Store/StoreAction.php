<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;

final readonly class StoreAction implements EventBookingMustBeStorable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(EventBookingStoringInput $input): void
    {
        $this->transactionRunner->run(fn () => $this->bookingGateway->store($input));
    }
}
