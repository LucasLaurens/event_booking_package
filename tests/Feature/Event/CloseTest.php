<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Exceptions\NotEventOwner;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidTransition;
use LucasLaurens\EventBooking\Application\UseCases\Event\CloseAction;

describe('Close an event', function (): void {
    it('successfully closes an event', function (Event $event): void {
        // Act
        app(CloseAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'state' => EventStatus::Closed->value,
        ]);
    })->with('close_event_success');

    it('refuses to close a draft event', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Draft->value]);

        // Act & Assert
        expect(fn () => app(CloseAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(InvalidTransition::class);
    });

    it('refuses it from someone else than the owner', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Published]);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(fn () => app(CloseAction::class)->handle(UserActor::ofUser($stranger->id), $event->id))
            ->toThrow(NotEventOwner::class);
    });
});
