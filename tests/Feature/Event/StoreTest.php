<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Actions\Event\StoreAction;
use LucasLaurens\EventBooking\Dto\Event\EventStoringInput;
use LucasLaurens\EventBooking\Models\User;

describe('Store an event', function (): void {
    it('successfully register an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $storingInput = new EventStoringInput(
            implode(' ', fake()->words()),
            fake()->sentence(),
            now()->copy()->addDays(rand(5, 10)),
            rand(2_500, 5_000),
            1,
            rand(1_000, 1_500),
            $owner->id
        );
        // Act
        (new StoreAction())->handle($storingInput);
        
        // Assert
        $this->assertDatabaseCount('events', 1);
    });
});
