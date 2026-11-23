<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Events\BookingDone;
use LucasLaurens\EventBooking\Application\Gateways\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingEventMustBeFinishable;

final readonly class DoneAction implements BookingEventMustBeFinishable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(Actor $actor, int $bookingId): void
    {
        $booking = $this->transactionRunner->run(function () use ($actor, $bookingId): Booking {
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $booking->finish($actor, $this->eventGateway->find($booking->eventId), CarbonImmutable::now());

            $this->bookingGateway->save($booking);

            return $booking;
        });

        $this->domainEventDispatcher->dispatch(new BookingDone($booking->id, $booking->eventId));
    }
}
