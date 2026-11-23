<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidTransition;
use LucasLaurens\EventBooking\Application\UseCases\Event\CloseAction;
use LucasLaurens\EventBooking\Domain\States\Event\{EventClosedState, EventDraftState};

describe('Close an event', function (): void {
    it('successfully closes an event', function (Event $event): void {
        // Act
        app(CloseAction::class)->handle($event->id);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'state' => EventClosedState::$name,
        ]);
    })->with('close_event_success');

    it('refuses to close a draft event', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventDraftState::$name]);

        // Act & Assert
        expect(fn () => app(CloseAction::class)->handle($event->id))
            ->toThrow(InvalidTransition::class);
    });
});
