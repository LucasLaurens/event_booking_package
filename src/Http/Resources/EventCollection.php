<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class EventCollection extends ResourceCollection
{
    /**
     * @return array{data: array<int, array<string, mixed>>}
     */
    public function toArray(Request $request): array
    {
        /** @var array<int, array<string, mixed>> $data */
        $data = EventResource::collection($this->collection)->toArray($request);

        return ['data' => $data];
    }
}
