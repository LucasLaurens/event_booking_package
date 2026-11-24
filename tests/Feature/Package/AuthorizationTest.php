<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\Queries\EventQueries;
use Illuminate\Support\Facades\Gate;
use LucasLaurens\EventBooking\Tests\Fixtures\{HostEventPolicy, User};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Policies', function (): void {
    it('lets only the owner manage an event', function (string $ability): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft]);
        $owner = User::query()->findOrFail($event->owner_id);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($owner)->allows($ability, $event))->toBeTrue()
            ->and(Gate::forUser($stranger)->allows($ability, $event))->toBeFalse();
    })->with(['update', 'publish', 'close']);

    it('lets a host extend a policy with its own rule', function (): void {
        // Arrange
        Gate::policy(EventRecord::class, HostEventPolicy::class);
        $located = EventRecord::factory()->create(['state' => EventStatus::Draft, 'location' => fake()->city()]);
        $unlocated = EventRecord::factory()->for(User::query()->findOrFail($located->owner_id), 'owner')
            ->create(['state' => EventStatus::Draft, 'location' => '']);
        $owner = User::query()->findOrFail($located->owner_id);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($owner)->allows('publish', $located))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('publish', $unlocated))->toBeFalse()
            ->and(Gate::forUser($stranger)->allows('publish', $located))->toBeFalse();
    });

    it('shows a draft to its owner only, and a published event to everyone', function (): void {
        // Arrange
        $draft = EventRecord::factory()->create(['state' => EventStatus::Draft]);
        $published = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $owner = User::query()->findOrFail($draft->owner_id);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($owner)->allows('view', $draft))->toBeTrue()
            ->and(Gate::forUser($stranger)->allows('view', $draft))->toBeFalse()
            ->and(Gate::forUser($stranger)->allows('view', $published))->toBeTrue();
    });

    it('lets anyone but the owner book an event', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $owner = User::query()->findOrFail($event->owner_id);
        $participant = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($participant)->allows('book', $event))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('book', $event))->toBeFalse();
    });

    it('lets the participant or the event owner cancel a booking', function (): void {
        // Arrange
        $booking = BookingRecord::factory()->create(['state' => BookingStatus::Active]);
        $participant = User::query()->findOrFail($booking->user_id);
        $owner = User::query()->findOrFail($booking->event->owner_id);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($participant)->allows('cancel', $booking))->toBeTrue()
            ->and(Gate::forUser($owner)->allows('cancel', $booking))->toBeTrue()
            ->and(Gate::forUser($stranger)->allows('cancel', $booking))->toBeFalse();
    });

    it('answers the same questions about the responses the actions and queries return', function (): void {
        // Arrange
        $record = EventRecord::factory()->create(['state' => EventStatus::Draft]);
        $event = app(EventQueries::class)->listOwnedBy($record->owner_id)[0];
        $owner = User::query()->findOrFail($record->owner_id);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(Gate::forUser($owner)->allows('publish', $event))->toBeTrue()
            ->and(Gate::forUser($stranger)->allows('publish', $event))->toBeFalse()
            ->and(Gate::forUser($stranger)->allows('view', $event))->toBeFalse();
    });
});

