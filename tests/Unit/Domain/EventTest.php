<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition, NotEventOwner, OwnerCannotBook};

function buildEvent(EventStatus $status = EventStatus::Published, int $remaining = 10, string $scheduledAt = '+1 month', int $ownerId = 1, int $cancellationWindowHours = 48, int $deposit = 5_000): Event
{
    return new Event(...[
        ...buildEventArguments(),
        'ownerId' => $ownerId,
        'scheduledAt' => new DateTimeImmutable($scheduledAt),
        'deposit' => Money::ofCents($deposit),
        'remainingSpots' => $remaining,
        'status' => $status,
        'cancellationWindowHours' => $cancellationWindowHours,
    ]);
}

function buildStranger(): UserActor
{
    return UserActor::ofUser(fake()->numberBetween(2, 1_000));
}

describe('Event', function (): void {
    it('lets its owner publish a draft', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft, ownerId: 1);

        // Act
        $event->publish(UserActor::ofUser(1), new DateTimeImmutable());

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Published);
    });

    it('refuses to be published or closed by someone else than its owner', function (string $operation): void {
        // Arrange
        $event = buildEvent($operation === 'publish' ? EventStatus::Draft : EventStatus::Published, ownerId: 1);

        // Act & Assert
        expect(fn () => 'close' === $operation ? $event->close(buildStranger(), '') : $event->publish(buildStranger(), new DateTimeImmutable()))->toThrow(NotEventOwner::class);
    })->with(['publish', 'close']);

    it('refuses to close a draft', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft, ownerId: 1);

        // Act & Assert
        expect(fn () => $event->close(UserActor::ofUser(1), ''))->toThrow(InvalidTransition::class);
    });

    it('knows its owner', function (): void {
        // Arrange
        $event = buildEvent(ownerId: 1);

        // Act & Assert
        expect($event->isOwnedBy(UserActor::ofUser(1)))->toBeTrue()
            ->and($event->isOwnedBy(buildStranger()))->toBeFalse();
    });

    it('reserves a pending spot for a participant', function (): void {
        // Arrange
        $event = buildEvent(remaining: 10, ownerId: 1);

        // Act
        $status = $event->reserveSpotFor(buildStranger(), new DateTimeImmutable());

        // Assert
        expect($status)->toBe(BookingStatus::Pending)
            ->and($event->getRemainingSpots())->toBe(9);
    });

    it('computes the balance left to pay on site', function (): void {
        // Act & Assert
        expect(buildEvent()->computeBalanceAfter(Money::ofCents(5_000))->cents)->toBe(20_000);
    });

    it('refuses a reservation', function (Event $event, UserActor $participant, string $expectedException): void {
        // Act & Assert
        expect(fn () => $event->reserveSpotFor($participant, new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'not published' => fn () => [buildEvent(EventStatus::Draft), buildStranger(), EventNotBookable::class],
        'already passed' => fn () => [buildEvent(scheduledAt: '-1 day'), buildStranger(), EventAlreadyPassed::class],
        'fully booked' => fn () => [buildEvent(remaining: 0), buildStranger(), EventFullyBooked::class],
        'its own owner' => fn () => [buildEvent(ownerId: 1), UserActor::ofUser(1), OwnerCannotBook::class],
    ]);

    it('records why its owner closed it', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Published, ownerId: 1);
        $reason = fake()->sentence();

        // Act
        $event->close(UserActor::ofUser(1), $reason);

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Closed)
            ->and($event->getClosingReason())->toBe($reason);
    });

    it('gives a spot back, never beyond its capacity', function (): void {
        // Arrange
        $event = buildEvent(remaining: 9);

        // Act
        $event->releaseSpot();
        $event->releaseSpot();

        // Assert
        expect($event->getRemainingSpots())->toBe(10);
    });

    it('knows when its cancellation window has opened', function (): void {
        // Arrange
        $event = buildEvent(scheduledAt: '+30 hours', cancellationWindowHours: 48);

        // Act & Assert
        expect($event->isWithinCancellationWindow(new DateTimeImmutable()))->toBeTrue()
            ->and(buildEvent(scheduledAt: '+3 days', cancellationWindowHours: 48)->isWithinCancellationWindow(new DateTimeImmutable()))->toBeFalse();
    });

    it('activates a reservation straight away when the event asks no deposit', function (): void {
        // Arrange
        $event = buildEvent(deposit: 0);

        // Act & Assert
        expect($event->reserveSpotFor(buildStranger(), new DateTimeImmutable()))->toBe(BookingStatus::Active);
    });

    it('stays bookable until it starts, the same day included', function (): void {
        // Arrange
        $now = new DateTimeImmutable('2026-06-15 15:00');
        $laterToday = new Event(...[...buildEventArguments(), 'scheduledAt' => new DateTimeImmutable('2026-06-15 18:00')]);
        $startedThisMorning = new Event(...[...buildEventArguments(), 'scheduledAt' => new DateTimeImmutable('2026-06-15 10:00')]);

        // Act & Assert
        expect($laterToday->reserveSpotFor(buildStranger(), $now))->toBe(BookingStatus::Pending)
            ->and(fn () => $startedThisMorning->reserveSpotFor(buildStranger(), $now))->toThrow(EventAlreadyPassed::class);
    });

    it('finishes once its day is over, by the system or its owner', function (string $actor): void {
        // Arrange
        $event = new Event(...[...buildEventArguments(), 'ownerId' => 1, 'scheduledAt' => new DateTimeImmutable('2026-06-15 10:00')]);
        $finisher = 'system' === $actor ? new SystemActor() : UserActor::ofUser(1);

        // Act
        $event->finish($finisher, new DateTimeImmutable('2026-06-16 00:00'));

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Done);
    })->with(['system', 'owner']);

    it('refuses to finish before the end of its day', function (): void {
        // Arrange
        $event = new Event(...[...buildEventArguments(), 'scheduledAt' => new DateTimeImmutable('2026-06-15 10:00')]);

        // Act & Assert
        expect(fn () => $event->finish(new SystemActor(), new DateTimeImmutable('2026-06-15 23:59')))->toThrow(EventNotYetPassed::class);
    });

    it('refuses a finish from someone else than the system or its owner', function (): void {
        // Arrange
        $event = new Event(...[...buildEventArguments(), 'ownerId' => 1, 'scheduledAt' => new DateTimeImmutable('-2 days')]);

        // Act & Assert
        expect(fn () => $event->finish(buildStranger(), new DateTimeImmutable()))->toThrow(NotEventOwner::class);
    });

    it('cannot finish a draft', function (): void {
        // Arrange
        $event = new Event(...[...buildEventArguments(), 'status' => EventStatus::Draft, 'scheduledAt' => new DateTimeImmutable('-2 days')]);

        // Act & Assert
        expect(fn () => $event->finish(new SystemActor(), new DateTimeImmutable()))->toThrow(InvalidTransition::class);
    });
});

/**
 * @return array<string, mixed>
 */
function buildEventArguments(): array
{
    return [
        'id' => fake()->numberBetween(1, 1_000),
        'ownerId' => 1,
        'name' => fake()->words(3, true),
        'description' => fake()->sentence(),
        'location' => fake()->address(),
        'scheduledAt' => new DateTimeImmutable('+1 month'),
        'price' => Money::ofCents(25_000),
        'deposit' => Money::ofCents(5_000),
        'capacity' => Capacity::ofSpots(10),
        'remainingSpots' => 10,
        'status' => EventStatus::Published,
        'cancellationWindowHours' => 48,
        'closingReason' => '',
        'pendingExpiryHours' => 24,
    ];
}

describe('Forgotten owner', function (): void {
    it('belongs to nobody once its owner was forgotten', function (): void {
        // Arrange
        $event = new Event(...[...buildEventArguments(), 'ownerId' => null]);

        // Act & Assert
        expect($event->isOwnedBy(buildStranger()))->toBeFalse()
            ->and($event->isOwnedBy(new SystemActor()))->toBeFalse();
    });
});
