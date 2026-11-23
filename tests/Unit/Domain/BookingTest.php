<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventNotYetPassed, InvalidTransition, NotBookingParty, NotEventOwner};

const PARTICIPANT_ID = 7;
const OWNER_ID = 1;

function buildBooking(BookingStatus $status, int $paid = 5_000, string $createdAt = 'now'): Booking
{
    return new Booking(
        id: fake()->numberBetween(1, 1_000),
        eventId: fake()->numberBetween(1, 1_000),
        userId: PARTICIPANT_ID,
        total: Money::ofCents($paid),
        balance: Money::ofCents(25_000 - $paid),
        status: $status,
        cancellationReason: '',
        refundDue: Money::zero(),
        createdAt: new DateTimeImmutable($createdAt),
    );
}

describe('Booking', function (): void {
    it('refunds a participant who cancels before the cancellation window', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active, paid: 5_000);
        $reason = fake()->sentence();

        // Act
        $booking->cancel(UserActor::ofUser(PARTICIPANT_ID), buildEvent(scheduledAt: '+5 days', ownerId: OWNER_ID), new DateTimeImmutable(), $reason);

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($booking->getRefundDue()->cents)->toBe(5_000)
            ->and($booking->getCancellationReason())->toBe($reason);
    });

    it('keeps the deposit of a participant who cancels inside the cancellation window', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active, paid: 5_000);

        // Act
        $booking->cancel(UserActor::ofUser(PARTICIPANT_ID), buildEvent(scheduledAt: '+1 day', ownerId: OWNER_ID), new DateTimeImmutable(), '');

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($booking->getRefundDue()->isZero())->toBeTrue();
    });

    it('refunds the whole payment when the owner cancels, even inside the window', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active, paid: 5_000);

        // Act
        $booking->cancel(UserActor::ofUser(OWNER_ID), buildEvent(scheduledAt: '+1 day', ownerId: OWNER_ID), new DateTimeImmutable(), '');

        // Assert
        expect($booking->getRefundDue()->cents)->toBe(5_000);
    });

    it('cancels a pending booking, nothing paid nothing refunded', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Pending, paid: 0);

        // Act
        $booking->cancel(UserActor::ofUser(PARTICIPANT_ID), buildEvent(ownerId: OWNER_ID), new DateTimeImmutable(), '');

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($booking->getRefundDue()->isZero())->toBeTrue();
    });

    it('refuses a cancellation from someone unrelated', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Active)->cancel(UserActor::ofUser(999), buildEvent(ownerId: OWNER_ID), new DateTimeImmutable(), ''))
            ->toThrow(NotBookingParty::class);
    });

    it('refuses to cancel a booking that is already done', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Done)->cancel(UserActor::ofUser(PARTICIPANT_ID), buildEvent(ownerId: OWNER_ID), new DateTimeImmutable(), ''))
            ->toThrow(InvalidTransition::class);
    });

    it('lets the system or the event owner finish it once the event took place', function (string $actor): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active);
        $finisher = 'system' === $actor ? new SystemActor() : UserActor::ofUser(OWNER_ID);

        // Act
        $booking->finish($finisher, buildEvent(scheduledAt: '-1 day', ownerId: OWNER_ID), new DateTimeImmutable());

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Done);
    })->with(['system', 'owner']);

    it('refuses a finish from a participant', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Active)->finish(UserActor::ofUser(PARTICIPANT_ID), buildEvent(scheduledAt: '-1 day', ownerId: OWNER_ID), new DateTimeImmutable()))
            ->toThrow(NotEventOwner::class);
    });

    it('refuses to finish a booking before its event', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Active)->finish(new SystemActor(), buildEvent(scheduledAt: '+1 day'), new DateTimeImmutable()))
            ->toThrow(EventNotYetPassed::class);
    });

    it('becomes active once its exact deposit is recorded', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Pending, paid: 0);

        // Act
        $booking->recordDepositPayment(Money::ofCents(5_000), buildEvent(EventStatus::Published));

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Active)
            ->and($booking->getTotal()->cents)->toBe(5_000)
            ->and($booking->getBalance()->cents)->toBe(20_000);
    });

    it('refuses a payment that is not the deposit', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Pending, paid: 0)->recordDepositPayment(Money::ofCents(5_001), buildEvent()))
            ->toThrow(DepositMismatch::class);
    });

    it('refuses a deposit on a booking that is no longer pending', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Active)->recordDepositPayment(Money::ofCents(5_000), buildEvent()))
            ->toThrow(InvalidTransition::class);
    });

    it('becomes overdue once its pending expiry has run out', function (): void {
        // Arrange
        $event = buildEvent(scheduledAt: '+1 month');
        $now = new DateTimeImmutable();

        // Act & Assert
        expect(buildBooking(BookingStatus::Pending, paid: 0, createdAt: '-25 hours')->isOverdue($event, $now))->toBeTrue()
            ->and(buildBooking(BookingStatus::Pending, paid: 0, createdAt: '-1 hour')->isOverdue($event, $now))->toBeFalse()
            ->and(buildBooking(BookingStatus::Active, createdAt: '-25 hours')->isOverdue($event, $now))->toBeFalse();
    });

    it('never stays pending beyond the start of its event', function (): void {
        // Arrange
        $startedEvent = buildEvent(scheduledAt: '-10 minutes');

        // Act & Assert
        expect(buildBooking(BookingStatus::Pending, paid: 0, createdAt: '-1 hour')->isOverdue($startedEvent, new DateTimeImmutable()))->toBeTrue();
    });

    it('cancels an unpaid booking for free', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Pending, paid: 0);

        // Act
        $booking->cancelUnpaid(Booking::EXPIRY_REASON);

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled)
            ->and($booking->getRefundDue()->isZero())->toBeTrue()
            ->and($booking->getCancellationReason())->toBe(Booking::EXPIRY_REASON);
    });

    it('refuses to cancel a paid booking as unpaid', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Active)->cancelUnpaid(Booking::EXPIRY_REASON))->toThrow(InvalidTransition::class);
    });
});

