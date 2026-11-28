<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition, NotEventOwner, OwnerCannotBook};

describe('Event', function (): void {
    it('lets its owner publish a draft', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Draft, ownerId: $ownerId);

        // Act
        $event->publish(UserActor::ofUser($ownerId), new DateTimeImmutable());

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Published);
    });

    it('refuses to be published or closed by someone else than its owner', function (string $operation): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent('publish' === $operation ? EventStatus::Draft : EventStatus::Published, ownerId: $ownerId);

        // Act & Assert
        expect(fn () => 'close' === $operation ? $event->close(buildStranger(), '') : $event->publish(buildStranger(), new DateTimeImmutable()))
            ->toThrow(NotEventOwner::class);
    })->with(['publish', 'close']);

    it('refuses to close a draft', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(fn () => buildEvent(EventStatus::Draft, ownerId: $ownerId)->close(UserActor::ofUser($ownerId), ''))->toThrow(InvalidTransition::class);
    });

    it('records why its owner closed it', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(EventStatus::Published, ownerId: $ownerId);
        $reason = fake()->sentence();

        // Act
        $event->close(UserActor::ofUser($ownerId), $reason);

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Closed)
            ->and($event->getClosingReason())->toBe($reason);
    });

    it('knows its owner, and belongs to nobody once the owner was forgotten', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(buildEvent(ownerId: $ownerId)->isOwnedBy(UserActor::ofUser($ownerId)))->toBeTrue()
            ->and(buildEvent(ownerId: $ownerId)->isOwnedBy(buildStranger()))->toBeFalse()
            ->and(buildEvent(ownerId: null)->isOwnedBy(new SystemActor()))->toBeFalse();
    });

    it('shows a draft to its owner only and a published event to everyone', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(buildEvent(EventStatus::Draft, ownerId: $ownerId)->isVisibleTo(UserActor::ofUser($ownerId)))->toBeTrue()
            ->and(buildEvent(EventStatus::Draft, ownerId: $ownerId)->isVisibleTo(buildStranger()))->toBeFalse()
            ->and(buildEvent(EventStatus::Published, ownerId: $ownerId)->isVisibleTo(buildStranger()))->toBeTrue();
    });

    it('can be booked by anyone but its owner', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(buildEvent(ownerId: $ownerId)->canBeBookedBy(buildStranger()))->toBeTrue()
            ->and(buildEvent(ownerId: $ownerId)->canBeBookedBy(UserActor::ofUser($ownerId)))->toBeFalse();
    });

    it('takes one spot per reservation', function (): void {
        // Arrange
        $event = buildEvent(remaining: 10);

        // Act
        $event->reserveSpotFor(buildStranger(), new DateTimeImmutable());

        // Assert
        expect($event->getRemainingSpots())->toBe(9);
    });

    it('starts bookings pending, or active when it asks no deposit', function (): void {
        // Act & Assert
        expect(buildEvent()->resolveInitialBookingStatus())->toBe(BookingStatus::Pending)
            ->and(buildEvent(deposit: 0)->resolveInitialBookingStatus())->toBe(BookingStatus::Active);
    });

    it('refuses a reservation', function (Closure $buildEvent, Closure $resolveParticipant, string $expectedException): void {
        // Arrange
        $ownerId = fakeOwnerId();

        // Act & Assert
        expect(fn () => $buildEvent($ownerId)->reserveSpotFor($resolveParticipant($ownerId), new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'not published' => [fn () => buildEvent(EventStatus::Draft), fn () => buildStranger(), EventNotBookable::class],
        'already started' => [fn () => buildEvent(scheduledAt: '-1 minute'), fn () => buildStranger(), EventAlreadyPassed::class],
        'fully booked' => [fn () => buildEvent(remaining: 0), fn () => buildStranger(), EventFullyBooked::class],
        'its own owner' => [fn (int $ownerId) => buildEvent(ownerId: $ownerId), fn (int $ownerId) => UserActor::ofUser($ownerId), OwnerCannotBook::class],
    ]);

    it('stays bookable until it starts, the same day included', function (): void {
        // Arrange
        $now = new DateTimeImmutable('2026-06-15 15:00');

        // Act & Assert
        expect(buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 18:00'))->hasStarted($now))->toBeFalse()
            ->and(buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00'))->hasStarted($now))->toBeTrue();
    });

    it('accepts exactly its deposit', function (): void {
        // Arrange
        $event = buildEvent(deposit: 5_000);

        // Act & Assert
        expect(fn () => $event->ensureDepositIs(Money::ofCents(5_001)))->toThrow(DepositMismatch::class);
        $event->ensureDepositIs(Money::ofCents(5_000));
    });

    it('computes the balance left to pay on site', function (): void {
        // Act & Assert
        expect(buildEvent()->computeBalanceAfter(Money::ofCents(5_000))->cents)->toBe(20_000);
    });

    it('knows when its cancellation window has opened', function (): void {
        // Act & Assert
        expect(buildEvent(scheduledAt: '+30 hours', cancellationWindowHours: 48)->isWithinCancellationWindow(new DateTimeImmutable()))->toBeTrue()
            ->and(buildEvent(scheduledAt: '+3 days', cancellationWindowHours: 48)->isWithinCancellationWindow(new DateTimeImmutable()))->toBeFalse();
    });

    it('never lets a pending booking last beyond its start', function (): void {
        // Arrange
        $event = buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00'));

        // Act & Assert
        expect($event->computePendingDeadlineFor(new DateTimeImmutable('2026-06-10 09:00')))->toEqual(new DateTimeImmutable('2026-06-11 09:00'))
            ->and($event->computePendingDeadlineFor(new DateTimeImmutable('2026-06-15 08:00')))->toEqual(new DateTimeImmutable('2026-06-15 10:00'));
    });

    it('cancels one of its bookings and gives the spot back, never beyond its capacity', function (): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(remaining: 9, ownerId: $ownerId);
        $booking = buildBooking(BookingStatus::Active);

        // Act
        $event->cancelBooking($booking, UserActor::ofUser($ownerId), new DateTimeImmutable(), '');

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($event->getRemainingSpots())->toBe(10);
    });

    it('expires an unpaid booking and gives the spot back', function (): void {
        // Arrange
        $event = buildEvent(remaining: 8);
        $booking = buildBooking(BookingStatus::Pending, paid: 0);

        // Act
        $event->expireUnpaidBooking($booking);

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($event->getRemainingSpots())->toBe(9);
    });

    it('finishes once its day is over, by the system or its owner', function (string $actor): void {
        // Arrange
        $ownerId = fakeOwnerId();
        $event = buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00'), ownerId: $ownerId);
        $finisher = 'system' === $actor ? new SystemActor() : UserActor::ofUser($ownerId);

        // Act
        $event->finish($finisher, new DateTimeImmutable('2026-06-16 00:00'));

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Done);
    })->with(['system', 'owner']);

    it('is upcoming while published and its day is not over', function (): void {
        // Arrange
        $now = new DateTimeImmutable('2026-06-15 23:59');

        // Act & Assert
        expect(buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00'))->isUpcoming($now))->toBeTrue()
            ->and(buildEvent(scheduledAt: new DateTimeImmutable('2026-06-14 10:00'))->isUpcoming($now))->toBeFalse()
            ->and(buildEvent(EventStatus::Draft, scheduledAt: new DateTimeImmutable('2026-06-16 10:00'))->isUpcoming($now))->toBeFalse();
    });

    it('bounds the due events with the same day rule as isDayOver', function (string $scheduledAt): void {
        // Arrange
        $now = new DateTimeImmutable('2026-06-16 08:00');
        $event = buildEvent(scheduledAt: new DateTimeImmutable($scheduledAt));

        // Act
        $isDueByBound = $event->details->scheduledAt < Event::computeDayOverBound($now);

        // Assert
        expect($isDueByBound)->toBe($event->isDayOver($now));
    })->with(['2026-06-15 00:00', '2026-06-15 23:59', '2026-06-16 00:00', '2026-06-16 07:59']);

    it('refuses a finish', function (Closure $buildEvent, Closure $resolveActor, string $now, string $expectedException): void {
        // Act & Assert
        expect(fn () => $buildEvent()->finish($resolveActor(), new DateTimeImmutable($now)))->toThrow($expectedException);
    })->with([
        'before the end of its day' => [fn () => buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00')), fn () => new SystemActor(), '2026-06-15 23:59', EventNotYetPassed::class],
        'from a stranger' => [fn () => buildEvent(scheduledAt: '-2 days', ownerId: fakeOwnerId()), fn () => buildStranger(), 'now', NotEventOwner::class],
        'of a draft' => [fn () => buildEvent(EventStatus::Draft, scheduledAt: '-2 days'), fn () => new SystemActor(), 'now', InvalidTransition::class],
    ]);
});
