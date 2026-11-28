<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

/**
 * Cancels the bookings whose deposit was not paid in time, each in its own transaction, and gives their spot back.
 */
final readonly class ExpirePendingBookingsAction implements PendingBookingsMustExpire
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
    public function handle(SystemActor $system): int
    {
        $expiredCount = 0;

        // Known limit: scans every pending booking; they expire within a day so they stay few. Filter in SQL if that changes.
        foreach ($this->bookingGateway->findPendingBookingIds() as $bookingId) {
            $expired = $this->transactionRunner->run(fn (): ?Booking => $this->expireIfOverdue($bookingId));

            if ($expired instanceof Booking) {
                $this->domainEventDispatcher->dispatch(...$expired->releaseEvents());
                ++$expiredCount;
            }
        }

        return $expiredCount;
    }

    /**
     * Null when the booking is no longer pending or still within its expiry: nothing happened.
     */
    private function expireIfOverdue(int $bookingId): ?Booking
    {
        // Event before booking, as every action locks them; a booking never moves to another event.
        $event = $this->eventGateway->findForUpdate($this->bookingGateway->find($bookingId)->eventId);
        $booking = $this->bookingGateway->findForUpdate($bookingId);

        if (! $booking->isOverdue($event, $this->clock->now())) {
            return null;
        }

        $event->expireUnpaidBooking($booking);
        $this->bookingGateway->save($booking);
        $this->eventGateway->save($event);

        return $booking;
    }
}
