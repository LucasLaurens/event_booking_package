<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Exception;
use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;
use LucasLaurens\EventBooking\Domain\States\Booking\{BookingActiveState, BookingCancelledState, BookingDoneState};

final class EloquentBookingGateway implements BookingGateway
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void
    {
        /** @var array<string, mixed> $eventBookingAttributeToStore */
        $eventBookingAttributeToStore = $input->all();

        /** @var Event $targetedEvent */
        $targetedEvent = Event::query()
            ->lockForUpdate()
            ->findOrFail(
                $eventBookingAttributeToStore['event_id']
            );

        // todo: create an application exception
        // todo: better dispatch of exception throwing
        throw_if(
            ! $targetedEvent->state->equals(EventPublishedState::class),
            new Exception('Event unavailable for booking')
        );
        throw_if(
            $targetedEvent->scheduled_at <= now()->startOfDay(),
            new Exception('Event scheduling is passed')
        );
        throw_if(
            0 === $targetedEvent->remaining,
            new Exception('Every event sport have been booked')
        );

        $targetedBooking = Booking::query()->make($eventBookingAttributeToStore);

        event(new TargetedBooking($targetedBooking));
        event(new TargetedEvent($targetedEvent));
        $targetedBooking->save();
    }

    /** @throws Throwable */
    public function cancel(BookingStateInput $input): void
    {
        throw_if(
            ! $input->state->equals(BookingActiveState::class),
            new Exception('Unavailable active booking to cancel')
        );

        $input->state->transitionTo(BookingCancelledState::class);
    }

    public function finish(EventSchedulingInput $schedulingInput): void
    {
        throw_if(
            $schedulingInput->scheduledAt->isFuture(),
            new Exception('The event has not already been passed')
        );

        throw_if(
            ! $schedulingInput->state->equals(BookingActiveState::class),
            new Exception('Unavailable active booking to finish')
        );

        $schedulingInput->state->transitionTo(BookingDoneState::class);
    }
}
