<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\DeleteAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventDeletingInput;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;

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
        app(DeleteAction::class)->handle(new EventDeletingInput(
            $lastEvent
        ));
        
        // Assert
        $this->assertDatabaseCount('events', 1);
    });
});
