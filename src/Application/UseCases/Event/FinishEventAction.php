<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, Clock, DomainEventDispatcher, EventGateway, TransactionRunner};

/**
 * Finishes one event from its own date: active bookings are done, bookings never paid are cancelled.
 */
final readonly class FinishEventAction implements EventMustBeFinishable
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
    public function handle(Actor $actor, int $eventId): void
    {
        /** @var array{Event, list<Booking>} $finished */
        $finished = $this->transactionRunner->run(function () use ($actor, $eventId): array {
            $now = $this->clock->now();
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->finish($actor, $now);

            $bookings = $this->bookingGateway->findOpenForEvent($eventId);

            foreach ($bookings as $booking) {
                if (BookingStatus::Active === $booking->getStatus()) {
                    $booking->finish($actor, $event, $now);
                } else {
                    $booking->cancelUnpaid(Booking::EXPIRY_REASON);
                }

                $this->bookingGateway->save($booking);
            }

            $this->eventGateway->save($event);

            return [$event, $bookings];
        });
        [$event, $bookings] = $finished;

        $this->domainEventDispatcher->dispatch(...$event->releaseEvents());

        foreach ($bookings as $booking) {
            $this->domainEventDispatcher->dispatch(...$booking->releaseEvents());
        }
    }
}
