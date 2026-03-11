<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Exception;
use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;
use LucasLaurens\EventBooking\Domain\States\Booking\{BookingActiveState, BookingCancelledState, BookingDoneState};

class EventBookingRepository implements EventBookingRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void
    {
        DB::transaction(function () use ($input): void {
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
        });
    }

    /** @throws Throwable */
    public function cancel(BookingStateInput $input): void
    {
        throw_if(
            ! $input->state->equals(BookingActiveState::class),
            new Exception('Unavailable active booking to cancel')
        );

        DB::transaction(function () use ($input): void {
            $input->state->transitionTo(BookingCancelledState::class);
        });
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

        DB::transaction(function () use ($schedulingInput): void {
            $schedulingInput->state->transitionTo(BookingDoneState::class);
        });
    }
}
