<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

final readonly class CancelAction implements BookingStateMustBeMutable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $actor, int $bookingId, string $reason = ''): void
    {
        $booking = $this->transactionRunner->run(function () use ($actor, $bookingId, $reason): Booking {
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $event = $this->eventGateway->findForUpdate($booking->eventId);

            $event->cancelBooking($booking, $actor, $this->clock->now(), $reason);

            $this->bookingGateway->save($booking);
            $this->eventGateway->save($event);

            return $booking;
        });

        $this->domainEventDispatcher->dispatch(BookingCancelledFactory::createFrom($booking));
    }
}
