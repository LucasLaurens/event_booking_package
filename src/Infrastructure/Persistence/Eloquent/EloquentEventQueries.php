<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\Queries\{EventPage, EventQueries};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

final readonly class EloquentEventQueries implements EventQueries
{
    public function __construct(
        private ConfiguredModels $models,
        private EventMapper $mapper,
    ) {
    }

    public function paginatePublished(int $page, int $perPage): EventPage
    {
        $paginator = $this->models->queryEvents()
            ->wherePublished()
            ->orderBy('scheduled_at')
            ->paginate(perPage: $perPage, page: $page);

        return new EventPage(
            events: array_values(array_map(
                $this->mapper->toResponse(...),
                $paginator->items(),
            )),
            page: $page,
            perPage: $perPage,
            total: $paginator->total(),
        );
    }

    public function listOwnedBy(int $ownerId): array
    {
        return array_values($this->models->queryEvents()
            ->whereOwnedBy($ownerId)
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn (EventRecord $record): EventResponse => $this->mapper->toResponse($record))
            ->all());
    }
}
