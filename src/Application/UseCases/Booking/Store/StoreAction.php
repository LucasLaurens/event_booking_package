<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;

final readonly class StoreAction implements EventBookingMustBeStorable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner
    ) {
    }

    /** @throws Throwable */
    public function handle(EventBookingStoringInput $input): BookingResponse
    {
        return BookingResponse::fromModel(
            $this->transactionRunner->run(fn (): Booking => $this->bookingGateway->store($input)),
        );
    }
}
