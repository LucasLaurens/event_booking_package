<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;
use LucasLaurens\EventBooking\Domain\States\Booking\{BookingActiveState, BookingCancelledState, BookingDoneState};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition};

final class EloquentBookingGateway implements BookingGateway
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): Booking
    {
        /** @var Event $targetedEvent */
        $targetedEvent = Event::query()->lockForUpdate()->findOrFail($input->eventId);

        if (! $targetedEvent->state->equals(EventPublishedState::class)) {
            throw EventNotBookable::becauseNotPublished($targetedEvent->id);
        }

        if ($targetedEvent->scheduled_at <= now()->startOfDay()) {
            throw EventAlreadyPassed::forBooking($targetedEvent->id);
        }

        if (0 === $targetedEvent->remaining) {
            throw EventFullyBooked::forEvent($targetedEvent->id);
        }

        $targetedBooking = Booking::query()->make([
            'event_id' => $input->eventId,
            'user_id' => $input->userId,
            'total' => $input->total,
        ]);

        event(new TargetedBooking($targetedBooking));
        event(new TargetedEvent($targetedEvent));
        $targetedBooking->save();

        return $targetedBooking;
    }

    /** @throws Throwable */
    public function cancel(int $bookingId): void
    {
        $booking = $this->findLockedBooking($bookingId);

        if (! $booking->state->equals(BookingActiveState::class)) {
            throw InvalidTransition::forBooking($bookingId, $booking->state->getValue(), BookingCancelledState::getMorphClass());
        }

        $booking->state->transitionTo(BookingCancelledState::class);
    }

    public function finish(int $bookingId): void
    {
        $booking = $this->findLockedBooking($bookingId);

        if ($booking->event->scheduled_at->isFuture()) {
            throw EventNotYetPassed::forBooking($bookingId);
        }

        if (! $booking->state->equals(BookingActiveState::class)) {
            throw InvalidTransition::forBooking($bookingId, $booking->state->getValue(), BookingDoneState::getMorphClass());
        }

        $booking->state->transitionTo(BookingDoneState::class);
    }

    private function findLockedBooking(int $bookingId): Booking
    {
        /** @var Booking $booking */
        $booking = Booking::query()->with('event')->lockForUpdate()->findOrFail($bookingId);

        return $booking;
    }

}
