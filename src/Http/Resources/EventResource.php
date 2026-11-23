<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

/**
 * Presents an EventResponse; turn a queried model into one with EventMapper::toResponse().
 */
final class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventResponse $event */
        $event = $this->resource;

        return [
            'id' => $event->id,
            'name' => $event->name,
            'description' => $event->description,
            'location' => $event->location,
            'scheduled_at' => $event->scheduledAt->toIso8601String(),
            'price' => $event->price,
            'deposit' => $event->deposit,
            'capacity' => $event->threshold,
            'remaining_spots' => $event->remaining,
            'state' => $event->state->value,
            'cancellation_window_hours' => $event->cancellationWindowHours,
            'pending_expiry_hours' => $event->pendingExpiryHours,
        ];
    }
}
