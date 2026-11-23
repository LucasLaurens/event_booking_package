<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\EventUpdatingInput;

final readonly class EloquentEventGateway implements EventGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private EventMapper $mapper,
    ) {
    }

    public function create(EventStoringInput $input, int $ownerId): Event
    {
        $model = $this->models->queryEvents()->make([
            'name' => $input->name,
            'description' => $input->description,
            'location' => $input->location,
            'scheduled_at' => $input->scheduledAt,
            'price' => $input->price,
            'deposit' => $input->deposit,
            'threshold' => $input->threshold,
        ]);
        $model->forceFill([
            'remaining' => $input->remaining,
            'owner_id' => $ownerId,
            'cancellation_window_hours' => $input->cancellationWindowHours ?? $this->resolveDefaultCancellationWindowHours(),
        ])->save();

        return $this->mapper->toEntity($model->refresh());
    }

    public function update(EventUpdatingInput $input): Event
    {
        $model = $this->models->queryEvents()->lockForUpdate()->findOrFail($input->id);
        $model->fill([
            'name' => $input->name,
            'description' => $input->description,
            'location' => $input->location,
            'scheduled_at' => $input->scheduledAt,
            'price' => $input->price,
            'deposit' => $input->deposit,
            'threshold' => $input->threshold,
            'cancellation_window_hours' => $input->cancellationWindowHours,
        ]);
        $model->forceFill(['remaining' => $input->remaining])->save();

        return $this->mapper->toEntity($model);
    }

    public function find(int $eventId): Event
    {
        return $this->mapper->toEntity($this->models->queryEvents()->findOrFail($eventId));
    }

    public function findForUpdate(int $eventId): Event
    {
        return $this->mapper->toEntity($this->models->queryEvents()->lockForUpdate()->findOrFail($eventId));
    }

    public function save(Event $event): void
    {
        $this->models->queryEvents()->whereKey($event->id)->update($this->mapper->toChangedAttributes($event));
    }

    private function resolveDefaultCancellationWindowHours(): int
    {
        /** @var int $hours */
        $hours = config('event-booking.cancellation_window_hours');

        return $hours;
    }
}
