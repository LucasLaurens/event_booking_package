<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventRevision;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventFrozen, InvalidAmount, InvalidCapacity, InvalidEventDetails, NotEventOwner, PastEventNotPublishable, PriceFrozen, ScheduleInPast};

/**
 * @param array<string, mixed> $overrides
 */
function buildRevision(array $overrides = []): EventRevision
{
    return new EventRevision(...[
        'name' => fake()->words(3, true),
        'description' => fake()->sentence(),
        'location' => fake()->city(),
        'scheduledAt' => new DateTimeImmutable('+2 months'),
        'price' => Money::ofCents(25_000),
        'deposit' => Money::ofCents(5_000),
        'capacity' => Capacity::ofSpots(10),
        'cancellationWindowHours' => 48,
        'pendingExpiryHours' => 24,
        ...$overrides,
    ]);
}

describe('Event revision', function (): void {
    it('refuses a deposit above the price', function (): void {
        // Act & Assert
        expect(fn () => buildRevision(['price' => Money::ofCents(5_000), 'deposit' => Money::ofCents(5_001)]))
            ->toThrow(InvalidAmount::class);
    });

    it('refuses invalid details', function (array $overrides): void {
        // Act & Assert
        expect(fn () => buildRevision($overrides))->toThrow(InvalidEventDetails::class);
    })->with([
        'name too short' => [['name' => 'ab']],
        'name too long' => [['name' => str_repeat('a', 256)]],
        'description too long' => [['description' => str_repeat('a', 256)]],
        'location too long' => [['location' => str_repeat('a', 256)]],
        'negative window' => [['cancellationWindowHours' => -1]],
        'no pending expiry' => [['pendingExpiryHours' => 0]],
    ]);
});

describe('Revising an event', function (): void {
    it('lets the owner change everything on a draft and derives the remaining spots', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft, remaining: 10, ownerId: 1);
        $revision = buildRevision(['price' => Money::ofCents(30_000), 'capacity' => Capacity::ofSpots(15)]);

        // Act
        $revised = $event->revise(UserActor::ofUser(1), $revision, new DateTimeImmutable());

        // Assert
        expect($revised->price->cents)->toBe(30_000)
            ->and($revised->name)->toBe($revision->name)
            ->and($revised->getRemainingSpots())->toBe(15);
    });

    it('keeps the taken spots when the capacity of a booked event grows', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Published, remaining: 7, ownerId: 1);

        // Act
        $revised = $event->revise(UserActor::ofUser(1), buildRevision(['capacity' => Capacity::ofSpots(12)]), new DateTimeImmutable());

        // Assert
        expect($revised->getRemainingSpots())->toBe(9);
    });

    it('knows when a published event was rescheduled', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Published, ownerId: 1);

        // Act
        $revised = $event->revise(UserActor::ofUser(1), buildRevision(['scheduledAt' => new DateTimeImmutable('+3 months')]), new DateTimeImmutable());

        // Assert
        expect($revised->hasBeenRescheduledFrom($event))->toBeTrue()
            ->and($event->hasBeenRescheduledFrom($event))->toBeFalse();
    });

    it('refuses a revision', function (Closure $buildEvent, EventRevision $revision, string $expectedException): void {
        // Act & Assert
        expect(fn () => $buildEvent()->revise(UserActor::ofUser(1), $revision, new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'closed event' => [fn () => buildEvent(EventStatus::Closed, ownerId: 1), fn () => buildRevision(), EventFrozen::class],
        'done event' => [fn () => buildEvent(EventStatus::Done, ownerId: 1), fn () => buildRevision(), EventFrozen::class],
        'date in the past' => [fn () => buildEvent(EventStatus::Draft, ownerId: 1), fn () => buildRevision(['scheduledAt' => new DateTimeImmutable('-1 hour')]), ScheduleInPast::class],
        'price of a booked event' => [fn () => buildEvent(EventStatus::Published, remaining: 9, ownerId: 1), fn () => buildRevision(['price' => Money::ofCents(30_000)]), PriceFrozen::class],
        'deposit of a booked event' => [fn () => buildEvent(EventStatus::Published, remaining: 9, ownerId: 1), fn () => buildRevision(['deposit' => Money::ofCents(1_000)]), PriceFrozen::class],
        'capacity below the bookings' => [fn () => buildEvent(EventStatus::Published, remaining: 4, ownerId: 1), fn () => buildRevision(['capacity' => Capacity::ofSpots(5)]), InvalidCapacity::class],
    ]);

    it('lets the price of a published event change while nobody booked it', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Published, remaining: 10, ownerId: 1);

        // Act
        $revised = $event->revise(UserActor::ofUser(1), buildRevision(['price' => Money::ofCents(30_000)]), new DateTimeImmutable());

        // Assert
        expect($revised->price->cents)->toBe(30_000);
    });

    it('refuses a revision from someone else than the owner', function (): void {
        // Act & Assert
        expect(fn () => buildEvent(EventStatus::Draft, ownerId: 1)->revise(buildStranger(), buildRevision(), new DateTimeImmutable()))
            ->toThrow(NotEventOwner::class);
    });
});

describe('Publishing an event', function (): void {
    it('refuses to publish a draft whose date has passed', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft, scheduledAt: '-1 day', ownerId: 1);

        // Act & Assert
        expect(fn () => $event->publish(UserActor::ofUser(1), new DateTimeImmutable()))
            ->toThrow(PastEventNotPublishable::class, 'already passed');
    });
});
