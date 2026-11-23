<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Event as EventEntity;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event as EventModel;

/**
 * Data Mapper between the Eloquent event row and the domain entity.
 */
final readonly class EventMapper
{
    public function toEntity(EventModel $model): EventEntity
    {
        return new EventEntity(
            id: $model->id,
            ownerId: $model->owner_id,
            name: $model->name,
            description: $model->description,
            location: $model->location,
            scheduledAt: $model->scheduled_at->toImmutable(),
            price: Money::ofCents($model->price),
            deposit: Money::ofCents($model->deposit),
            capacity: Capacity::ofSpots($model->threshold),
            remainingSpots: $model->remaining,
            status: $model->state,
            cancellationWindowHours: $model->cancellation_window_hours,
            closingReason: $model->closing_reason,
        );
    }

    /**
     * The columns a domain operation may change on an existing event.
     *
     * @return array{state: string, remaining: int, closing_reason: string}
     */
    public function toChangedAttributes(EventEntity $event): array
    {
        return [
            'state' => $event->getStatus()->value,
            'remaining' => $event->getRemainingSpots(),
            'closing_reason' => $event->getClosingReason(),
        ];
    }

    /**
     * Public so a host can present an event it queried itself.
     */
    public function toResponse(EventModel $model): EventResponse
    {
        return EventResponse::fromEntity($this->toEntity($model));
    }
}
