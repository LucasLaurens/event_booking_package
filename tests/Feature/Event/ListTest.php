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
        Event::factory()
            ->for($owner, 'owner')
            ->count(10)
            ->create();
        // Act
        $response = actingAs($owner)->get(route('events.all'));
        // Assert
        $response->assertOk();
    });
});
