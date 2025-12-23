<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LucasLaurens\EventBooking\Domain\Entities\Event;

final class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            'name' => $event->name,
            'description' => $event->description,
            'scheduled_at' => $event->scheduled_at,
            'price' => $event->price,
            'has_deposit' => $event->has_deposit,
            'deposit' => $event->deposit,
            'status' => $event->status,
        ];
    }
}
