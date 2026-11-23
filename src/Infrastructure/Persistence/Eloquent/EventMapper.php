<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event as EventEntity;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventRevision, Money};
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
            pendingExpiryHours: $model->pending_expiry_hours,
        );
    }

    /**
     * The columns an owner sets on an event.
     *
     * @return array<string, int|string|DateTimeImmutable>
     */
    public function toRevisionAttributes(EventRevision $revision): array
    {
        return [
            'name' => $revision->name,
            'description' => $revision->description,
            'location' => $revision->location,
            'scheduled_at' => $revision->scheduledAt,
            'price' => $revision->price->cents,
            'deposit' => $revision->deposit->cents,
            'threshold' => $revision->capacity->spots,
            'cancellation_window_hours' => $revision->cancellationWindowHours,
            'pending_expiry_hours' => $revision->pendingExpiryHours,
        ];
    }

    /**
     * The columns a domain operation may change on an existing event.
     *
     * @return array<string, int|string|DateTimeImmutable>
     */
    public function toChangedAttributes(EventEntity $event): array
    {
        return [
            'name' => $event->name,
            'description' => $event->description,
            'location' => $event->location,
            'scheduled_at' => $event->scheduledAt,
            'price' => $event->price->cents,
            'deposit' => $event->deposit->cents,
            'threshold' => $event->capacity->spots,
            'cancellation_window_hours' => $event->cancellationWindowHours,
            'pending_expiry_hours' => $event->pendingExpiryHours,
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
