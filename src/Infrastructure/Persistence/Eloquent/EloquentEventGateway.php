<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\Gateways\EventGateway;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventRevision;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event as EventModel;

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

    public function findPublishedEventIdsScheduledBefore(DateTimeImmutable $moment): array
    {
        /** @var list<int> $ids */
        $ids = $this->models->queryEvents()->published()->where('scheduled_at', '<', $moment)->orderBy('scheduled_at')->pluck('id')->all();

        return $ids;
    }

    public function findEventsOwnedBy(int $ownerId): array
    {
        return array_values($this->models->queryEvents()
            ->ownedBy($ownerId)
            ->get()
            ->map(fn (EventModel $model): Event => $this->mapper->toEntity($model))
            ->all());
    }

    public function delete(int $eventId): void
    {
        $this->models->queryEvents()->whereKey($eventId)->delete();
    }

    public function anonymiseEventsOwnedBy(int $ownerId): void
    {
        $this->models->queryEvents()->ownedBy($ownerId)->update(['owner_id' => null, 'closing_reason' => '']);
    }

    public function save(Event $event): void
    {
        $this->models->queryEvents()->whereKey($event->id)->update($this->mapper->toChangedAttributes($event));
    }
}
