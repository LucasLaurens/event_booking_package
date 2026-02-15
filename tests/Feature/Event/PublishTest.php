<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Event\EventStateInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishAction;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Publish an event', function (): void {
    it('successfully publish an event', function (Event $event): void {
        // Arrange
        $stateInput = new EventStateInput($event->state);

        // Act
        app(PublishAction::class)->handle($stateInput);

        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $event->name,
            'scheduled_at' => $event->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventPublishedState::$name,
        ]);
    })->with('publish_event_success');
});
