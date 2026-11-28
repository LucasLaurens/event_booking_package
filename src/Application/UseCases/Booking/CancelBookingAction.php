<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Refund};
use LucasLaurens\EventBooking\Application\UseCases\Payment\BookingRefunds;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

final readonly class CancelBookingAction implements BookingMustBeCancellable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
        private BookingRefunds $bookingRefunds,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $actor, int $bookingId, string $reason = ''): void
    {
        // A booking never moves to another event, so its event is read before any lock is taken.
        $eventId = $this->bookingGateway->find($bookingId)->eventId;

        /** @var array{Booking, list<Refund>} $cancelled */
        $cancelled = $this->transactionRunner->run(function () use ($actor, $bookingId, $eventId, $reason): array {
            // Event, booking, payment, then refund: every action locks in this order, so none deadlock.
            $event = $this->eventGateway->findForUpdate($eventId);
            $booking = $this->bookingGateway->findForUpdate($bookingId);

            $event->cancelBooking($booking, $actor, $this->clock->now(), $reason);

            $this->bookingGateway->save($booking);
            $this->eventGateway->save($event);

            return [$booking, $this->bookingRefunds->storeRefundDueOf($booking)];
        });
        [$booking, $refunds] = $cancelled;

        $this->domainEventDispatcher->dispatch(...$booking->releaseEvents());
        $this->bookingRefunds->requestAndAnnounce($refunds);
    }
}
