<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Exceptions\PastEventNotPublishable;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Exceptions\NotEventOwner;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Domain\Exceptions\InvalidTransition;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishAction;

describe('Publish an event', function (): void {
    it('successfully publish an event', function (Event $event): void {
        // Act
        app(PublishAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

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
        expect(fn () => app(PublishAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(InvalidTransition::class);
    });

    it('refuses it from someone else than the owner', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Draft]);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(fn () => app(PublishAction::class)->handle(UserActor::ofUser($stranger->id), $event->id))
            ->toThrow(NotEventOwner::class);
    });

    it('refuses to publish a draft whose date has passed, saying why', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Draft, 'scheduled_at' => now()->subDay()]);

        // Act & Assert
        expect(fn () => app(PublishAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(PastEventNotPublishable::class, 'date has already passed');
    });
});

