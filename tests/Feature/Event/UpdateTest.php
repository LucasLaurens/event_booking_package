<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\{Update\EventUpdatingInput, Update\UpdateAction};
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;

describe('Update an event', function (): void {
    it('successfully update an existing event', function (Event $event, User $owner, array $updatingData): void {
        // Arrange
        $updatingInput = new EventUpdatingInput(
            id: $event->id,
            name: $updatingData['name'],
            scheduled_at: $updatingData['scheduled_at'],
            price: $updatingData['price'],
            threshold: $updatingData['threshold'],
            remaining: $updatingData['remaining'],
        );

        // Act
        app(UpdateAction::class)->handle($updatingInput);

        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $updatingData['name'],
            'scheduled_at' => $updatingData['scheduled_at']->format('Y-m-d H:i:s'),
            'price' => $updatingData['price'],
            'state' => EventDraftState::$name,
            'threshold' => $updatingData['threshold'],
            'remaining' => $updatingData['remaining'],
            'owner_id' => $owner->id,
        ]);
    })->with('update_event_success');
});
