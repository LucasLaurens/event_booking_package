<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Exception;
use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Events\EventBooking;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Application\UseCases\Booking\EventBookingStoringInput;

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
            throw_if(0 === $targetedEvent->remaining, new Exception('Event is already sold out'));

            Booking::query()->create($eventBookingAttributeToStore);

            event(new EventBooking($targetedEvent));
        });
    }
}
