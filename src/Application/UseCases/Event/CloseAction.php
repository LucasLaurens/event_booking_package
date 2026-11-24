<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Events\EventClosed;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingCancelledFactory;
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

/**
 * Closing an event cancels its open bookings in the same transaction; the owner refunds them in full.
 */
final readonly class CloseAction implements EventMustBeClosable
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
        /** @var list<Booking> $cancelledBookings */
        $cancelledBookings = $this->transactionRunner->run(function () use ($owner, $eventId, $reason): array {
            $event = $this->eventGateway->findForUpdate($eventId);
            $event->close($owner, $reason);

            $now = $this->clock->now();

            $bookings = $this->bookingGateway->findOpenForEvent($eventId);

            foreach ($bookings as $booking) {
                $event->cancelBooking($booking, $owner, $now, $reason);
                $this->bookingGateway->save($booking);
            }

            $this->eventGateway->save($event);

            return $bookings;
        });

        $this->domainEventDispatcher->dispatch(new EventClosed($eventId));

        foreach ($cancelledBookings as $booking) {
            $this->domainEventDispatcher->dispatch(BookingCancelledFactory::createFrom($booking));
        }
    }
}
