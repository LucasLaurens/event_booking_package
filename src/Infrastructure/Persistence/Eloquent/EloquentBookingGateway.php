<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition};

final class EloquentBookingGateway implements BookingGateway
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): Booking
    {
        /** @var Event $event */
        $event = Event::query()->lockForUpdate()->findOrFail($input->eventId);

        if (EventStatus::Published !== $event->state) {
            throw EventNotBookable::becauseNotPublished($event->id);
        }

        if ($event->scheduled_at <= now()->startOfDay()) {
            throw EventAlreadyPassed::forBooking($event->id);
        }

        if (0 === $event->remaining) {
            throw EventFullyBooked::forEvent($event->id);
        }

        $isDepositPaid = $input->total > 0;

        if ($isDepositPaid && $input->total !== $event->deposit) {
            throw DepositMismatch::forEvent($event->id, $event->deposit, $input->total);
        }

        $booking = Booking::query()->create([
            'event_id' => $event->id,
            'user_id' => $input->userId,
            'total' => $input->total,
            'remaining' => $event->price - $input->total,
            'state' => $isDepositPaid ? BookingStatus::Active : BookingStatus::Pending,
        ]);
        $event->decrement('remaining');

        return $booking;
    }

    public function cancel(int $bookingId): Booking
    {
        $booking = $this->findLockedBooking($bookingId);
        $this->transitionTo($booking, BookingStatus::Cancelled);

        return $booking;
    }

    public function finish(int $bookingId): Booking
    {
        $booking = $this->findLockedBooking($bookingId);

        if ($booking->event->scheduled_at->isFuture()) {
            throw EventNotYetPassed::forBooking($bookingId);
        }

        $this->transitionTo($booking, BookingStatus::Done);

        return $booking;
    }

    private function findLockedBooking(int $bookingId): Booking
    {
        /** @var Booking $booking */
        $booking = Booking::query()->with('event')->lockForUpdate()->findOrFail($bookingId);

        return $booking;
    }

    private function transitionTo(Booking $booking, BookingStatus $target): void
    {
        if (! $booking->state->canTransitionTo($target)) {
            throw InvalidTransition::forBooking($booking->id, $booking->state->value, $target->value);
        }

        $booking->state = $target;
        $booking->save();
    }
}
