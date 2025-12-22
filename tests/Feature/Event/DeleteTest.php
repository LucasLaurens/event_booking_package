<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Actions\Event\DeleteAction;
use LucasLaurens\EventBooking\Dto\Event\EventDeletingInput;
use LucasLaurens\EventBooking\Models\Event;
use LucasLaurens\EventBooking\Models\User;

describe('Delete an event', function (): void {
    it('successfully deletes an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->count(2)
            ->create();
        /** @var Event $lastEvent */
        $lastEvent = $ownerEventList->last();
        // Act
        (new DeleteAction())->handle(new EventDeletingInput(
            $lastEvent
        ));
        
        // Assert
        $this->assertDatabaseCount('events', 1);
    });
});
