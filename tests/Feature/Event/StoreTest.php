<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\StoreAction;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;

describe('Store an event', function (): void {
    it('successfully register an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $storingInput = new EventStoringInput(
            implode(' ', fake()->words()),
            now()->copy()->addDays(rand(5, 10)),
            rand(2_500, 5_000),
            1,
            rand(1_000, 1_500),
            10,
            10,
            $owner->id,
            fake()->sentence()
        );
        
        // Act
        app(StoreAction::class)->handle($storingInput);
        
        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $storingInput->name,
            'scheduled_at' => $storingInput->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventDraftState::$name,
        ]);
    });
});
