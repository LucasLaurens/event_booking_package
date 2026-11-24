<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use Carbon\CarbonImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\Gateways\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\{DomainEventDispatcher, TransactionRunner};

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
                $this->domainEventDispatcher->dispatch(BookingCancelledFactory::createFrom($expired));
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
        $booking = $this->bookingGateway->findForUpdate($bookingId);

        if (BookingStatus::Pending !== $booking->getStatus()) {
            return null;
        }

        $event = $this->eventGateway->findForUpdate($booking->eventId);

        if (! $booking->isOverdue($event, CarbonImmutable::now())) {
            return null;
        }

        $booking->cancelUnpaid(Booking::EXPIRY_REASON);
        $event->releaseSpot();
        $this->bookingGateway->save($booking);
        $this->eventGateway->save($event);

        return $booking;
    }
}
