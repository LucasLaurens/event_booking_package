<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\{EventUpdatingInput, UpdateAction};

describe('Update an event', function (): void {
    it('successfully update an existing event', function (Event $event, User $owner, array $updatingData): void {
        // Arrange
        $updatingInput = new EventUpdatingInput(
            id: $event->id,
            name: $updatingData['name'],
            description: $updatingData['description'],
            scheduledAt: $updatingData['scheduled_at'],
            price: $updatingData['price'],
            deposit: $updatingData['deposit'],
            threshold: $updatingData['threshold'],
            remaining: $updatingData['remaining'],
        );

        // Act
        $response = app(UpdateAction::class)->handle($updatingInput);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->id)->toBe($event->id)
            ->and($response->name)->toBe($updatingData['name'])
            ->and($response->deposit)->toBe($updatingData['deposit'])
            ->and($response->state)->toBe(EventDraftState::$name)
            ->and($response->ownerId)->toBe($owner->id);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $updatingData['name'],
            'description' => $updatingData['description'],
            'scheduled_at' => $updatingData['scheduled_at']->format('Y-m-d H:i:s'),
            'price' => $updatingData['price'],
            'deposit' => $updatingData['deposit'],
            'state' => EventDraftState::$name,
            'threshold' => $updatingData['threshold'],
            'remaining' => $updatingData['remaining'],
            'owner_id' => $owner->id,
        ]);
    })->with('update_event_success');
});
