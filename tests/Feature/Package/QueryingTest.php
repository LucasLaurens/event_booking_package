<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Querying events', function (): void {
    it('lists only the published events', function (): void {
        // Arrange
        $published = EventRecord::factory()->count(2)->create(['state' => EventStatus::Published]);
        EventRecord::factory()->create(['state' => EventStatus::Draft]);
        EventRecord::factory()->create(['state' => EventStatus::Closed]);

        // Act
        $foundIds = EventRecord::query()->wherePublished()->pluck('id')->all();

        // Assert
        expect($foundIds)->toEqualCanonicalizing($published->pluck('id')->all());
    });

    it('lists only the events of one owner', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $owned = EventRecord::factory()->count(2)->for($owner, 'owner')->create();
        EventRecord::factory()->create();

        // Act
        $foundIds = EventRecord::query()->whereOwnedBy($owner->id)->pluck('id')->all();

        // Assert
        expect($foundIds)->toEqualCanonicalizing($owned->pluck('id')->all());
    });
});

describe('Mass assignment', function (): void {
    it('never lets an array set the state, the owner or the remaining spots of an event', function (): void {
        // Act
        $event = new EventRecord([
            'state' => EventStatus::Published->value,
            'owner_id' => fake()->numberBetween(1, 1_000),
            'remaining' => fake()->numberBetween(1, 1_000),
        ]);

        // Assert
        expect($event->getAttributes())->not->toHaveKeys(['owner_id', 'remaining'])
            ->and($event->state)->toBe(EventStatus::Draft);
    });

    it('refuses to fill a booking from an array: state, participant and amounts only change through the actions', function (): void {
        // Act & Assert
        expect(fn () => new BookingRecord([
            'state' => BookingStatus::Active->value,
            'user_id' => fake()->numberBetween(1, 1_000),
            'total' => fake()->numberBetween(1, 1_000),
        ]))->toThrow(MassAssignmentException::class);
    });
});
