<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event as EventEntity;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventDetails, Money};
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
            details: new EventDetails(
                name: $model->name,
                description: $model->description,
                location: $model->location,
                scheduledAt: $model->scheduled_at->toImmutable(),
                price: Money::ofCents($model->price),
                deposit: Money::ofCents($model->deposit),
                capacity: Capacity::ofSpots($model->threshold),
                cancellationWindowHours: $model->cancellation_window_hours,
                pendingExpiryHours: $model->pending_expiry_hours,
            ),
            remainingSpots: $model->remaining,
            status: $model->state,
            closingReason: $model->closing_reason,
        );
    }

    /**
     * The columns an owner sets on an event.
     *
     * @return array<string, int|string|DateTimeImmutable>
     */
    public function toDetailsAttributes(EventDetails $details): array
    {
        return [
            'name' => $details->name,
            'description' => $details->description,
            'location' => $details->location,
            'scheduled_at' => $details->scheduledAt,
            'price' => $details->price->cents,
            'deposit' => $details->deposit->cents,
            'threshold' => $details->capacity->spots,
            'cancellation_window_hours' => $details->cancellationWindowHours,
            'pending_expiry_hours' => $details->pendingExpiryHours,
        ];
    }

    /**
     * Every column a domain operation may change on an existing event.
     *
     * @return array<string, int|string|DateTimeImmutable>
     */
    public function toChangedAttributes(EventEntity $event): array
    {
        return [
            ...$this->toDetailsAttributes($event->details),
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
