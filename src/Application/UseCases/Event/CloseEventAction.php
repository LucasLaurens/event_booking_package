<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, Clock, DomainEventDispatcher, EventGateway, TransactionRunner};

/**
 * Closing an event cancels its open bookings in the same transaction; the owner refunds them in full.
 */
final readonly class CloseEventAction implements EventMustBeClosable
{
    public function __construct(
        private EventGateway $eventGateway,
        private BookingGateway $bookingGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $owner, int $eventId, string $reason = ''): void
    {
        /** @var array{Event, list<Booking>} $closed */
        $closed = $this->transactionRunner->run(function () use ($owner, $eventId, $reason): array {
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->close($owner, $reason);

            $now = $this->clock->now();
            $bookings = $this->bookingGateway->findOpenForEvent($eventId);

            foreach ($bookings as $booking) {
                $event->cancelBooking($booking, $owner, $now, $reason);
                $this->bookingGateway->save($booking);
            }

            $this->eventGateway->save($event);

            return [$event, $bookings];
        });
        [$event, $bookings] = $closed;

        $this->domainEventDispatcher->dispatch(...$event->releaseEvents());

        foreach ($bookings as $booking) {
            $this->domainEventDispatcher->dispatch(...$booking->releaseEvents());
        }
    }
}
