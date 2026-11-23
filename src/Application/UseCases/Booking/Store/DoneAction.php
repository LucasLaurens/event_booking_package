<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Events\BookingDone;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingEventMustBeFinishable
};

final readonly class DoneAction implements BookingEventMustBeFinishable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(int $bookingId): void
    {
        $booking = $this->transactionRunner->run(fn (): Booking => $this->bookingGateway->finish($bookingId));
        $this->domainEventDispatcher->dispatch(new BookingDone($booking->id, $booking->event_id));
    }
}
