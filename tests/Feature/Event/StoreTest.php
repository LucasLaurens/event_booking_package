<?php

declare(strict_types=1);

use Carbon\Carbon;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\StoreAction;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;

describe('Store an event', function (): void {
    it('successfully register an event', function (
        string $name,
        Carbon $scheduledAt,
        int $price,
        int $deposit,
        int $threshold,
        int $remaining,
        string $description,
    ): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $storingInput = new EventStoringInput(
            $name,
            $scheduledAt,
            $price,
            $deposit,
            $threshold,
            $remaining,
            $owner->id,
            $description,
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
    })->with('store_event_success');
});
