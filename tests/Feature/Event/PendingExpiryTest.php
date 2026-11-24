<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction;

describe('Pending expiry', function (): void {
    it('keeps the pending expiry the owner chose for the event', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $hours = fake()->numberBetween(1, 72);
        $input = new CreateEventInput(name: fake()->words(3, true), scheduledAt: now()->addMonth(), price: 25_000, deposit: 5_000, capacity: 10, pendingExpiryHours: $hours);

        // Act
        $response = app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), $input);

        // Assert
        expect($response->pendingExpiryHours)->toBe($hours);
        $this->assertDatabaseHas('events', ['id' => $response->id, 'pending_expiry_hours' => $hours]);
    });

    it('falls back to the pending expiry configured by the host', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $configuredHours = fake()->numberBetween(1, 72);
        config(['event-booking.pending_expiry_hours' => $configuredHours]);
        $input = new CreateEventInput(name: fake()->words(3, true), scheduledAt: now()->addMonth(), price: 25_000, deposit: 5_000, capacity: 10);

        // Act
        $response = app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), $input);

        // Assert
        expect($response->pendingExpiryHours)->toBe($configuredHours);
    });
});
