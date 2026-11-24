<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidTransition, NotEventOwner, PastEventNotPublishable};

describe('Publish an event', function (): void {
    it('successfully publish an event', function (EventRecord $event): void {
        // Act
        app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'state' => EventStatus::Published->value,
        ]);
    })->with('publish_event_success');

    it('refuses to publish an event that is already published', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published->value]);

        // Act & Assert
        expect(fn () => app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(InvalidTransition::class);
    });

    it('refuses it from someone else than the owner', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft]);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(fn () => app(PublishEventAction::class)->handle(UserActor::ofUser($stranger->id), $event->id))
            ->toThrow(NotEventOwner::class);
    });

    it('refuses to publish a draft whose date has passed, saying why', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft, 'scheduled_at' => now()->subDay()]);

        // Act & Assert
        expect(fn () => app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(PastEventNotPublishable::class, 'date has already passed');
    });
});
