<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use Carbon\Carbon;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\StoreAction;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

describe('Store an event', function (): void {
    it('successfully register an event', function (
        User $owner,
        string $name,
        Carbon $scheduledAt,
        int $price,
        int $deposit,
        int $threshold,
        int $remaining,
        string $description,
    ): void {
        // Arrange
        $storingInput = new EventStoringInput(
            name: $name,
            scheduledAt: $scheduledAt,
            price: $price,
            deposit: $deposit,
            threshold: $threshold,
            remaining: $remaining,
            description: $description,
            location: $location = fake()->address(),
        );

        // Act
        $response = app(StoreAction::class)->handle(UserActor::ofUser($owner->id), $storingInput);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->name)->toBe($name)
            ->and($response->deposit)->toBe($deposit)
            ->and($response->state)->toBe(EventStatus::Draft)
            ->and($response->ownerId)->toBe($owner->id)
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
});
