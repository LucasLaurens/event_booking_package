<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidTransition;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishAction;

describe('Publish an event', function (): void {
    it('successfully publish an event', function (Event $event): void {
        // Act
        app(PublishAction::class)->handle($event->id);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'state' => EventStatus::Published->value,
        ]);
    })->with('publish_event_success');

    it('refuses to publish an event that is already published', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Published->value]);

        // Act & Assert
        expect(fn () => app(PublishAction::class)->handle($event->id))
            ->toThrow(InvalidTransition::class);
    });
});
