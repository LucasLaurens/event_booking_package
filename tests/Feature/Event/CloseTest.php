<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\CloseAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventStateInput;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\States\Event\EventClosedState;

describe('Close an event', function (): void {
    it('successfully closes an event', function (Event $event): void {
        // Arrange
        $stateInput = new EventStateInput($event->state);

        // Act
        app(CloseAction::class)->handle($stateInput);

        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $event->name,
            'scheduled_at' => $event->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventClosedState::$name,
        ]);
    })->with('close_event_success');
});
