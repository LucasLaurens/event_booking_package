<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventUpdatingInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\StoreAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\UpdateAction;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;

describe('Update an event', function (): void {
    it('successfully update an existing event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($owner, 'owner')
            ->create([
                'name' => implode(' ', fake()->words()),
                'scheduled_At' => now()->copy()->addDays(rand(5, 10)),
                'price' => rand(2_500, 5_000),
                'has_deposit' => 1,
                'deposit' => rand(1_000, 1_500),
                'description' => fake()->sentence()
            ]);
        
        $updatingInput = new EventUpdatingInput(
            $event->id,
            $newName = implode(' ', fake()->words()),
            $newScheduledAt = now()->copy()->addDays(rand(5, 10)),
            $newPrice = rand(2_500, 5_000),
        );
        
        // Act
        app(UpdateAction::class)->handle($updatingInput);
        
        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $newName,
            'scheduled_at' => $newScheduledAt,
            'price' => $newPrice,
            'owner_id' => $owner->id,
        ]);
    });
});
