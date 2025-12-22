<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Models\Event;
use LucasLaurens\EventBooking\Models\User;

use function Pest\Laravel\actingAs;

describe('Delete an event', function (): void {
    it('successfully deletes an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->count(2)
            ->create();
        
        // Act
        $response = actingAs($owner)->delete(
            route(
                'events.delete',
                ['event' => $ownerEventList->last()]
            )
        );
        
        // Assert
        $response->assertNoContent();
        $this->assertDatabaseCount('events', 1);
    });
});
