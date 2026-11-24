<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\AlreadyBooked;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Domain\Events\{BookingActivated, BookingCreated};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

final readonly class StoreAction implements EventBookingMustBeStorable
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
    public function handle(UserActor $participant, int $eventId): BookingResponse
    {
        $booking = BookingResponse::fromEntity($this->transactionRunner->run(function () use ($participant, $eventId): Booking {
            // The event row lock serialises bookings of one event, so the duplicate check cannot race.
            $event = $this->eventGateway->findForUpdate($eventId);

            if ($this->bookingGateway->hasOpenBookingFor($eventId, $participant->userId)) {
                throw AlreadyBooked::forEvent($eventId, $participant->userId);
            }

            $event->reserveSpotFor($participant, $this->clock->now());
            $booking = $this->bookingGateway->create(
                $event->id,
                $participant->userId,
                Money::zero(),
                $event->details->price,
                $event->resolveInitialBookingStatus(),
            );
            $this->eventGateway->save($event);

            return $booking;
        }));

        $this->domainEventDispatcher->dispatch(new BookingCreated($booking->id, $booking->eventId, $participant->userId));

        if (BookingStatus::Active === $booking->state) {
            $this->domainEventDispatcher->dispatch(new BookingActivated($booking->id, $booking->eventId));
        }

        return $booking;
    }
}
