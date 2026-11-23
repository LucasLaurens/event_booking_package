<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Application\Gateways\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};

final readonly class CancelAction implements BookingStateMustBeMutable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $actor, int $bookingId, string $reason = ''): void
    {
        $booking = $this->transactionRunner->run(function () use ($actor, $bookingId, $reason): Booking {
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $event = $this->eventGateway->findForUpdate($booking->eventId);

            $booking->cancel($actor, $event, CarbonImmutable::now(), $reason);
            $event->releaseSpot();

            $this->bookingGateway->save($booking);
            $this->eventGateway->save($event);

            return $booking;
        });

        $this->domainEventDispatcher->dispatch(BookingCancelledFactory::createFrom($booking));
    }
}
