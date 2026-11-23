<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidTransition;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\EventUpdatingInput;

final class EloquentEventGateway implements EventGateway
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): Event
    {
        return Event::query()->create([
            'name' => $input->name,
            'description' => $input->description,
            'scheduled_at' => $input->scheduledAt,
            'price' => $input->price,
            'deposit' => $input->deposit,
            'threshold' => $input->threshold,
            'remaining' => $input->remaining,
            'owner_id' => $input->ownerId,
        ]);
    }

    /** @throws Throwable */
    public function update(EventUpdatingInput $input): Event
    {
        /** @var Event $event */
        $event = Event::query()->lockForUpdate()->findOrFail($input->id);
        $event->update([
            'name' => $input->name,
            'description' => $input->description,
            'scheduled_at' => $input->scheduledAt,
            'price' => $input->price,
            'deposit' => $input->deposit,
            'threshold' => $input->threshold,
            'remaining' => $input->remaining,
        ]);

        return $event;
    }

    /** @throws Throwable */
    public function close(int $eventId): void
    {
        $this->transitionTo($eventId, EventStatus::Closed);
    }

    /** @throws Throwable */
    public function publish(int $eventId): void
    {
        $this->transitionTo($eventId, EventStatus::Published);
    }

    private function transitionTo(int $eventId, EventStatus $target): void
    {
        /** @var Event $event */
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        if (! $event->state->canTransitionTo($target)) {
            throw InvalidTransition::forEvent($eventId, $event->state->value, $target->value);
        }

        $event->state = $target;
        $event->save();
    }
}
