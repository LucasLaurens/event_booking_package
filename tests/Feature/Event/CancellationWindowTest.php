<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction;

function buildStoringInput(?int $cancellationWindowHours): CreateEventInput
{
    return new CreateEventInput(
        name: fake()->words(3, true),
        scheduledAt: now()->addMonth(),
        price: 25_000,
        deposit: 5_000,
        capacity: 10,
        cancellationWindowHours: $cancellationWindowHours,
    );
}

describe('Cancellation window', function (): void {
    it('keeps the window the owner chose for the event', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $hours = fake()->numberBetween(1, 120);

        // Act
        $response = app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), buildStoringInput($hours));

        // Assert
        expect($response->cancellationWindowHours)->toBe($hours);
        $this->assertDatabaseHas('events', ['id' => $response->id, 'cancellation_window_hours' => $hours]);
    });

    it('falls back to the window configured by the host', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $configuredHours = fake()->numberBetween(1, 120);
        config(['event-booking.cancellation_window_hours' => $configuredHours]);

        // Act
        $response = app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), buildStoringInput(null));

        // Assert
        expect($response->cancellationWindowHours)->toBe($configuredHours);
    });
});
