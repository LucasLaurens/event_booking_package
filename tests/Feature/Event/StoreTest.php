<?php

declare(strict_types=1);

use Carbon\Carbon;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidAmount;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction;

describe('Store an event', function (): void {
    it('successfully register an event', function (
        User $owner,
        string $name,
        Carbon $scheduledAt,
        int $price,
        int $deposit,
        int $threshold,
        string $description,
    ): void {
        // Arrange
        $storingInput = new CreateEventInput(
            name: $name,
            scheduledAt: $scheduledAt,
            price: $price,
            deposit: $deposit,
            capacity: $threshold,
            description: $description,
            location: $location = fake()->address(),
        );

        // Act
        $response = app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), $storingInput);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->name)->toBe($name)
            ->and($response->deposit)->toBe($deposit)
            ->and($response->status)->toBe(EventStatus::Draft)
            ->and($response->ownerId)->toBe($owner->id)
            ->and($response->remainingSpots)->toBe($threshold)
            ->and($response->location)->toBe($location);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'id' => $response->id,
            'name' => $name,
            'description' => $description,
            'location' => $location,
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            'state' => EventStatus::Draft->value,
        ]);
    })->with('store_event_success');

    it('refuses an event whose deposit exceeds its price', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $input = new CreateEventInput(name: fake()->words(3, true), scheduledAt: now()->addMonth(), price: 5_000, deposit: 5_001, capacity: 10);

        // Act & Assert
        expect(fn () => app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), $input))->toThrow(InvalidAmount::class);
    });
});
