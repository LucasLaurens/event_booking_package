<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Exception;
use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Events\BookingEvent;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\EventBookingStoringInput;

class EventBookingRepository implements EventBookingRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void
    {
        // todo: store by specific feature rules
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
            throw_if(
                $targetedEvent->scheduled_at <= now()->startOfDay(),
                new Exception('Event scheduling is passed')
            );
            throw_if(
                0 === $targetedEvent->remaining,
                new Exception('Every event sport have been booked')
            );

            Booking::query()->create($eventBookingAttributeToStore);

            event(new BookingEvent($targetedEvent));
        });
    }
}
