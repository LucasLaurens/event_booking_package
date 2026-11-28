<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\Ports\EventGateway;
use LucasLaurens\EventBooking\Domain\Exceptions\EventNotFound;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventDetails;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

final readonly class EloquentEventGateway implements EventGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private EventMapper $mapper,
    ) {
    }

    public function create(EventDetails $details, int $ownerId): Event
    {
        $model = $this->models->queryEvents()->make();
        $model->forceFill([
            ...$this->mapper->toDetailsAttributes($details),
            'remaining' => $details->capacity->spots,
            'owner_id' => $ownerId,
        ])->save();

        return $this->mapper->toEntity($model->refresh());
    }

    public function find(int $eventId): Event
    {
        return $this->mapper->toEntity($this->models->queryEvents()->find($eventId) ?? throw EventNotFound::withId($eventId));
    }

    public function findForUpdate(int $eventId): Event
    {
        return $this->mapper->toEntity($this->models->queryEvents()->lockForUpdate()->find($eventId) ?? throw EventNotFound::withId($eventId));
    }

    public function findPublishedEventIdsScheduledBefore(DateTimeImmutable $moment): array
    {
        /** @var list<int> $ids */
        $ids = $this->models->queryEvents()->wherePublished()->where('scheduled_at', '<', $moment)->orderBy('scheduled_at')->pluck('id')->all();

        return $ids;
    }

    public function findEventsOwnedBy(int $ownerId): array
    {
        return array_values($this->models->queryEvents()
            ->whereOwnedBy($ownerId)
            ->get()
            ->map(fn (EventRecord $model): Event => $this->mapper->toEntity($model))
            ->all());
    }

    public function delete(int $eventId): void
    {
        $this->models->queryEvents()->whereKey($eventId)->delete();
    }

    public function unlinkEventsOwnedBy(int $ownerId): void
    {
        $this->models->queryEvents()->whereOwnedBy($ownerId)->update(['owner_id' => null, 'closing_reason' => '']);
    }

    public function save(Event $event): void
    {
        $this->models->queryEvents()->whereKey($event->id)->update($this->mapper->toChangedAttributes($event));
    }
}
