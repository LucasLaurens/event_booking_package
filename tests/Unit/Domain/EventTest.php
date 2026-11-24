<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition, NotEventOwner, OwnerCannotBook};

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
        $event = buildEvent('publish' === $operation ? EventStatus::Draft : EventStatus::Published, ownerId: 1);

        // Act & Assert
        expect(fn () => 'close' === $operation ? $event->close(buildStranger(), '') : $event->publish(buildStranger(), new DateTimeImmutable()))
            ->toThrow(NotEventOwner::class);
    })->with(['publish', 'close']);

    it('refuses to close a draft', function (): void {
        // Act & Assert
        expect(fn () => buildEvent(EventStatus::Draft, ownerId: 1)->close(UserActor::ofUser(1), ''))->toThrow(InvalidTransition::class);
    });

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

    it('knows its owner, and belongs to nobody once the owner was forgotten', function (): void {
        // Act & Assert
        expect(buildEvent(ownerId: 1)->isOwnedBy(UserActor::ofUser(1)))->toBeTrue()
            ->and(buildEvent(ownerId: 1)->isOwnedBy(buildStranger()))->toBeFalse()
            ->and(buildEvent(ownerId: null)->isOwnedBy(new SystemActor()))->toBeFalse();
    });

    it('shows a draft to its owner only and a published event to everyone', function (): void {
        // Act & Assert
        expect(buildEvent(EventStatus::Draft, ownerId: 1)->isVisibleTo(UserActor::ofUser(1)))->toBeTrue()
            ->and(buildEvent(EventStatus::Draft, ownerId: 1)->isVisibleTo(buildStranger()))->toBeFalse()
            ->and(buildEvent(EventStatus::Published, ownerId: 1)->isVisibleTo(buildStranger()))->toBeTrue();
    });

    it('can be booked by anyone but its owner', function (): void {
        // Act & Assert
        expect(buildEvent(ownerId: 1)->canBeBookedBy(buildStranger()))->toBeTrue()
            ->and(buildEvent(ownerId: 1)->canBeBookedBy(UserActor::ofUser(1)))->toBeFalse();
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
        // Act & Assert
        expect(fn () => $buildEvent()->reserveSpotFor($resolveParticipant(), new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'not published' => [fn () => buildEvent(EventStatus::Draft), fn () => buildStranger(), EventNotBookable::class],
        'already started' => [fn () => buildEvent(scheduledAt: '-1 minute'), fn () => buildStranger(), EventAlreadyPassed::class],
        'fully booked' => [fn () => buildEvent(remaining: 0), fn () => buildStranger(), EventFullyBooked::class],
        'its own owner' => [fn () => buildEvent(ownerId: 1), fn () => UserActor::ofUser(1), OwnerCannotBook::class],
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
        $event = buildEvent(remaining: 9, ownerId: 1);
        $booking = buildBooking(BookingStatus::Active);

        // Act
        $event->cancelBooking($booking, UserActor::ofUser(1), new DateTimeImmutable(), '');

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
        $event = buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00'), ownerId: 1);
        $finisher = 'system' === $actor ? new SystemActor() : UserActor::ofUser(1);

        // Act
        $event->finish($finisher, new DateTimeImmutable('2026-06-16 00:00'));

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Done);
    })->with(['system', 'owner']);

    it('refuses a finish', function (Closure $buildEvent, Closure $resolveActor, string $now, string $expectedException): void {
        // Act & Assert
        expect(fn () => $buildEvent()->finish($resolveActor(), new DateTimeImmutable($now)))->toThrow($expectedException);
    })->with([
        'before the end of its day' => [fn () => buildEvent(scheduledAt: new DateTimeImmutable('2026-06-15 10:00')), fn () => new SystemActor(), '2026-06-15 23:59', EventNotYetPassed::class],
        'from a stranger' => [fn () => buildEvent(scheduledAt: '-2 days', ownerId: 1), fn () => buildStranger(), 'now', NotEventOwner::class],
        'of a draft' => [fn () => buildEvent(EventStatus::Draft, scheduledAt: '-2 days'), fn () => new SystemActor(), 'now', InvalidTransition::class],
    ]);
});
