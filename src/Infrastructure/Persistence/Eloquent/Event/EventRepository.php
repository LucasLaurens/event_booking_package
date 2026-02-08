<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event;

use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\States\Event\EventCancelledState;
use LucasLaurens\EventBooking\Application\UseCases\Event\{EventDeletingInput, EventStoringInput, EventUpdatingInput};

class EventRepository implements EventRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): void
    {
        DB::transaction(function () use ($input): void {
            /** @var array<string, mixed> $eventAttributeToStore */
            $eventAttributeToStore = $input->only(
                'name',
                'description',
                'scheduled_at',
                'price',
                'has_deposit',
                'deposit',
                'threshold',
                'remaining',
                'owner_id',
            )->all();
            Event::query()->create($eventAttributeToStore);
        });
    }

    /** @throws Throwable */
    public function update(EventUpdatingInput $input): void
    {
        DB::transaction(function () use ($input): void {
            /** @var Event $event */
            $event = Event::query()->findOrFail($input->id);
            /** @var array<string, mixed> $eventAttributeToUpdate */
            $eventAttributeToUpdate = [
                'name' => $input->name ?? $event->name,
                'description' => $input->description ?? $event->description,
                'scheduled_at' => $input->scheduled_at ?? $event->scheduled_at,
                'price' => $input->price ?? $event->price,
                'has_deposit' => $input->has_deposit ?? $event->has_deposit,
                'deposit' => $input->deposit ?? $event->deposit,
                'threshold' => $input->threshold ?? $event->threshold,
                'remaining' => $input->remaining ?? $event->remaining,
            ];
            $event->update($eventAttributeToUpdate);
        });
    }

    /** @throws Throwable */
    public function cancel(EventDeletingInput $input): void
    {
        DB::transaction(function () use ($input): void {
            $input->event->state->transitionTo(EventCancelledState::class);
        });
    }
}
