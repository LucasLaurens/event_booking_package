<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use LucasLaurens\EventBooking\Enums\EventStatus;
use LucasLaurens\EventBooking\Models\User;

use function Pest\Laravel\actingAs;

describe('Store an event', function (): void {
    it('successfully register an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        
        // Act
        $response = actingAs($owner)->post(
            route('events.store'),
            [
                'name' => implode(' ', fake()->words()),
                'description' => fake()->sentence(),
                'scheduled_at' => now()->copy()
                    ->addDays(rand(5, 10))
                    ->format('Y-m-d H:i:s'),
                'price' => rand(2_500, 5_000),
                'has_deposit' => 1,
                'deposit' => rand(1_000, 1_500),
            ]
        );
        
        // Assert
        $response->assertCreated();
        $this->assertDatabaseCount('events', 1);
    });
});
