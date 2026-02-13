<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Exception;
use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;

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
}
