<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\CancelAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventCancellingInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventStateInput;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Event\EventCancelledState;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Cancel an event', function (): void {
    it('successfully cancels an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->create(['state' => EventPublishedState::$name]);
        
        // Act
        app(CancelAction::class)->handle(new EventStateInput(
            $ownerEventList->state
        ));
        
        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $ownerEventList->name,
            'scheduled_at' => $ownerEventList->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventCancelledState::$name,
        ]);
    });
});
