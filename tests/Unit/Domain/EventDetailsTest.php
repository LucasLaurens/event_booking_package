<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventDetails;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\Exceptions\{CancellationWindowFrozen, EventFrozen, InvalidAmount, InvalidCapacity, InvalidEventDetails, NotEventOwner, PastEventNotPublishable, PriceFrozen, ScheduleInPast};


describe('Event details', function (): void {
    it('refuses a deposit above the price', function (): void {
        // Act & Assert
        expect(fn () => buildDetails(['price' => Money::ofCents(5_000), 'deposit' => Money::ofCents(5_001)]))
            ->toThrow(InvalidAmount::class);
    });

    it('refuses invalid details', function (array $overrides): void {
        // Act & Assert
        expect(fn () => buildDetails($overrides))->toThrow(InvalidEventDetails::class);
    })->with([
        'name too short' => [['name' => 'ab']],
        'name too long' => [['name' => str_repeat('a', 256)]],
        'description too long' => [['description' => str_repeat('a', 256)]],
        'location too long' => [['location' => str_repeat('a', 256)]],
        'negative window' => [['cancellationWindowHours' => -1]],
        'no pending expiry' => [['pendingExpiryHours' => 0]],
        'window above the maximum' => [['cancellationWindowHours' => EventDetails::MAX_CANCELLATION_WINDOW_HOURS + 1]],
        'pending expiry above the maximum' => [['pendingExpiryHours' => EventDetails::MAX_PENDING_EXPIRY_HOURS + 1]],
    ]);
});

describe('Revising an event', function (): void {
    it('lets the owner change everything on a draft and derives the remaining spots', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Draft, remaining: 10, ownerId: $ownerId);
        $revision = buildDetails(['price' => Money::ofCents(30_000), 'capacity' => Capacity::ofSpots(15)]);

        // Act
        $revised = $event->revise(UserActor::ofUser($ownerId), $revision, new DateTimeImmutable());

        // Assert
        expect($revised->details->price->cents)->toBe(30_000)
            ->and($revised->details->name)->toBe($revision->name)
            ->and($revised->getRemainingSpots())->toBe(15);
    });

    it('keeps the taken spots when the capacity of a booked event grows', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Published, remaining: 7, ownerId: $ownerId);

        // Act
        $revised = $event->revise(UserActor::ofUser($ownerId), buildDetails(['capacity' => Capacity::ofSpots(12)]), new DateTimeImmutable());

        // Assert
        expect($revised->getRemainingSpots())->toBe(9);
    });

    it('refuses a revision', function (Closure $buildEvent, EventDetails $revision, string $expectedException): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(fn () => $buildEvent($ownerId)->revise(UserActor::ofUser($ownerId), $revision, new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'closed event' => [fn (int $ownerId) => buildEvent(EventStatus::Closed, ownerId: $ownerId), fn () => buildDetails(), EventFrozen::class],
        'done event' => [fn (int $ownerId) => buildEvent(EventStatus::Done, ownerId: $ownerId), fn () => buildDetails(), EventFrozen::class],
        'date in the past' => [fn (int $ownerId) => buildEvent(EventStatus::Draft, ownerId: $ownerId), fn () => buildDetails(['scheduledAt' => new DateTimeImmutable('-1 hour')]), ScheduleInPast::class],
        'price of a booked event' => [fn (int $ownerId) => buildEvent(EventStatus::Published, remaining: 9, ownerId: $ownerId), fn () => buildDetails(['price' => Money::ofCents(30_000)]), PriceFrozen::class],
        'deposit of a booked event' => [fn (int $ownerId) => buildEvent(EventStatus::Published, remaining: 9, ownerId: $ownerId), fn () => buildDetails(['deposit' => Money::ofCents(1_000)]), PriceFrozen::class],
        'capacity below the bookings' => [fn (int $ownerId) => buildEvent(EventStatus::Published, remaining: 4, ownerId: $ownerId), fn () => buildDetails(['capacity' => Capacity::ofSpots(5)]), InvalidCapacity::class],
        'cancellation window of a booked event' => [fn (int $ownerId) => buildEvent(EventStatus::Published, remaining: 9, ownerId: $ownerId), fn () => buildDetails(['cancellationWindowHours' => fake()->numberBetween(49, 500)]), CancellationWindowFrozen::class],
    ]);

    it('lets the price of a published event change while nobody booked it', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Published, remaining: 10, ownerId: $ownerId);

        // Act
        $revised = $event->revise(UserActor::ofUser($ownerId), buildDetails(['price' => Money::ofCents(30_000)]), new DateTimeImmutable());

        // Assert
        expect($revised->details->price->cents)->toBe(30_000);
    });

    it('lets the cancellation window of a published event change while nobody booked it', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Published, remaining: 10, ownerId: $ownerId);
        $hours = fake()->numberBetween(49, 500);

        // Act
        $revised = $event->revise(UserActor::ofUser($ownerId), buildDetails(['cancellationWindowHours' => $hours]), new DateTimeImmutable());

        // Assert
        expect($revised->details->cancellationWindowHours)->toBe($hours);
    });

    it('refuses a revision from someone else than the owner', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(fn () => buildEvent(EventStatus::Draft, ownerId: $ownerId)->revise(buildStranger(), buildDetails(), new DateTimeImmutable()))
            ->toThrow(NotEventOwner::class);
    });
});

describe('Publishing an event', function (): void {
    it('refuses to publish a draft whose date has passed', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Draft, scheduledAt: '-1 day', ownerId: $ownerId);

        // Act & Assert
        expect(fn () => $event->publish(UserActor::ofUser($ownerId), new DateTimeImmutable()))
            ->toThrow(PastEventNotPublishable::class, 'already passed');
    });
});
