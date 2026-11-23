<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Domain\Events\{BookingActivated, BookingCreated};
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};

final readonly class StoreAction implements EventBookingMustBeStorable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(EventBookingStoringInput $input): BookingResponse
    {
        $booking = BookingResponse::fromModel(
            $this->transactionRunner->run(fn (): Booking => $this->bookingGateway->store($input)),
        );

        $this->domainEventDispatcher->dispatch(new BookingCreated($booking->id, $booking->eventId, $booking->userId));

        if (BookingStatus::Active === $booking->state) {
            $this->domainEventDispatcher->dispatch(new BookingActivated($booking->id, $booking->eventId));
        }

        return $booking;
    }
}
