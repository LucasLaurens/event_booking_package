<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Models\User;
use LucasLaurens\EventBooking\Models\Event;

use function Pest\Laravel\actingAs;

describe('List of events', function (): void {
    it('successfully returns the list of event to the owner', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->count(20)
            ->create();
        
        // Act
        $response = actingAs($owner)->get(route('events.all'));
        /** @var Event $firstEvent */
        $firstEvent = $ownerEventList->firstOrFail();
        
        // Assert
        $response->assertOk();
        $response->assertJsonStructure(['data', 'meta']);
        $response->assertJsonCount(10, 'data');
        $response->assertJsonPath('data.0.name', $firstEvent->name);
    });
});
