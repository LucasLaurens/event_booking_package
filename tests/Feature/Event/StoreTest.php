<?php

declare(strict_types=1);

use Carbon\Carbon;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\StoreAction;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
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
            ownerId: $owner->id,
            description: $description,
        );

        // Act
        $response = app(StoreAction::class)->handle($storingInput);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->name)->toBe($name)
            ->and($response->deposit)->toBe($deposit)
            ->and($response->state)->toBe(EventDraftState::$name)
            ->and($response->ownerId)->toBe($owner->id);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'id' => $response->id,
            'name' => $name,
            'description' => $description,
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            'state' => EventDraftState::$name,
        ]);
    })->with('store_event_success');
});
