<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use LucasLaurens\EventBooking\Http\Resources\EventResource;
use LucasLaurens\EventBooking\Application\Queries\EventQueries;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

describe('Event resource', function (): void {
    it('presents an event response', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['location' => fake()->city()]);
        $response = app(EventQueries::class)->listOwnedBy($event->owner_id)[0];

        // Act
        $presented = (new EventResource($response))->toArray(new Request());

        // Assert
        expect($presented)->toMatchArray([
            'id' => $event->id,
            'name' => $event->name,
            'location' => $event->location,
            'price' => $event->price,
            'deposit' => $event->deposit,
            'capacity' => $event->threshold,
            'remaining_spots' => $event->remaining,
            'status' => $event->state->value,
        ]);
    });
});
