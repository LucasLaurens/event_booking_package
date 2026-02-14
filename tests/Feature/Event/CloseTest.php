<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\CloseAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventStateInput;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventClosedState;

describe('Close an event', function (): void {
    it('successfully closes an event', function (array $eventOverrides): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->create($eventOverrides);

        // Act
        app(CloseAction::class)->handle(new EventStateInput(
            $ownerEventList->state
        ));

        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $ownerEventList->name,
            'scheduled_at' => $ownerEventList->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventClosedState::$name,
        ]);
    })->with('close_event_success');
});
