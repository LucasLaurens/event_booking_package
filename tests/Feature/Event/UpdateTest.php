<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\{Event, User};
use LucasLaurens\EventBooking\Application\UseCases\Event\{EventUpdatingInput, UpdateAction};
use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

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
                'scheduled_At' => $scheduleAt = now()->copy()->addDays(rand(5, 10)),
                'price' => rand(2_500, 5_000),
                'state' => EventDraftState::$name,
                'has_deposit' => 1,
                'deposit' => rand(1_000, 1_500),
                'threshold' => 10,
                'remaining' => 10,
                'description' => fake()->sentence(),
            ]);

        $updatingInput = new EventUpdatingInput(
            id: $event->id,
            name: $newName = implode(' ', fake()->words()),
            scheduled_at: $newScheduledAt = $scheduleAt->copy()->addDays(rand(5, 10)),
            price: $newPrice = rand(2_500, 5_000),
            threshold: $threshold = 15,
            remaining: $remaining = 15,
        );

        // Act
        app(UpdateAction::class)->handle($updatingInput);

        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $newName,
            'scheduled_at' => $newScheduledAt->format('Y-m-d H:i:s'),
            'price' => $newPrice,
            'state' => EventDraftState::$name,
            'threshold' => $threshold,
            'remaining' => $remaining,
            'owner_id' => $owner->id,
        ]);
    });
});
