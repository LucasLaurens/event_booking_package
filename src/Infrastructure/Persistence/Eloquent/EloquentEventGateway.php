<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventRevision;

final readonly class EloquentEventGateway implements EventGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private EventMapper $mapper,
    ) {
    }

    public function create(EventRevision $revision, int $ownerId): Event
    {
        $model = $this->models->queryEvents()->make();
        $model->forceFill([
            ...$this->mapper->toRevisionAttributes($revision),
            'remaining' => $revision->capacity->spots,
            'owner_id' => $ownerId,
        ])->save();

        return $this->mapper->toEntity($model->refresh());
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
}
