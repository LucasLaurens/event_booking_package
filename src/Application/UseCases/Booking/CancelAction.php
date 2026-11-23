<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Events\BookingCancelled;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};

final readonly class CancelAction implements BookingStateMustBeMutable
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
        $booking = $this->transactionRunner->run(fn (): Booking => $this->bookingGateway->cancel($bookingId));
        $this->domainEventDispatcher->dispatch(new BookingCancelled($booking->id, $booking->event_id));
    }
}
