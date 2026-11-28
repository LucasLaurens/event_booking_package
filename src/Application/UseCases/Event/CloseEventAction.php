<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event, Refund};
use LucasLaurens\EventBooking\Application\UseCases\Payment\BookingRefunds;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, Clock, DomainEventDispatcher, EventGateway, TransactionRunner};

/**
 * Closing an event cancels its open bookings and stores their refunds in the same transaction, then
 * requests the refunds one by one. O(n) queries and provider calls for n open bookings.
 * shortcut: about four queries per paid booking inside the transaction, so close events of thousands of
 * bookings from a queued job (docs/payments.md); batch the payment and refund lookups if that grows.
 */
final readonly class CloseEventAction implements EventMustBeClosable
{
    public function __construct(
        private EventGateway $eventGateway,
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
        private BookingRefunds $bookingRefunds,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, int $eventId, string $reason = ''): void
    {
        /** @var array{Event, list<Booking>, list<Refund>} $closed */
        $closed = $this->transactionRunner->run(function () use ($owner, $eventId, $reason): array {
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->close($owner, $reason);

            $now = $this->clock->now();
            $bookings = $this->bookingGateway->findOpenForEvent($eventId);
            $refunds = [];

            foreach ($bookings as $booking) {
                $event->cancelBooking($booking, $owner, $now, $reason);
                $this->bookingGateway->save($booking);
                array_push($refunds, ...$this->bookingRefunds->storeRefundDueOf($booking));
            }

            $this->eventGateway->save($event);

            return [$event, $bookings, $refunds];
        });
        [$event, $bookings, $refunds] = $closed;

        $this->domainEventDispatcher->dispatch(...$event->releaseEvents());

        foreach ($bookings as $booking) {
            $this->domainEventDispatcher->dispatch(...$booking->releaseEvents());
        }

        $this->bookingRefunds->requestAndAnnounce($refunds);
    }
}
