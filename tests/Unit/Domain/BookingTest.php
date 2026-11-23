<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventNotYetPassed, InvalidTransition};

function buildBooking(BookingStatus $status): Booking
{
    return new Booking(
        id: fake()->numberBetween(1, 1_000),
        eventId: fake()->numberBetween(1, 1_000),
        userId: fake()->numberBetween(1, 1_000),
        total: Money::ofCents(5_000),
        balance: Money::ofCents(20_000),
        status: $status,
    );
}

describe('Booking', function (): void {
    it('cancels an active booking', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active);

        // Act
        $booking->cancel();

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Cancelled);
    });

    it('refuses to cancel a booking that is not active', function (): void {
        // Act & Assert
        expect(fn () => buildBooking(BookingStatus::Pending)->cancel())->toThrow(InvalidTransition::class);
    });

    it('finishes an active booking once its event has taken place', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active);
        $event = buildEvent(EventStatus::Published, scheduledAt: '-1 day');

        // Act
        $booking->finish($event, new DateTimeImmutable());

        // Assert
        expect($booking->getStatus())->toBe(BookingStatus::Done);
    });

    it('refuses to finish a booking before its event', function (): void {
        // Arrange
        $booking = buildBooking(BookingStatus::Active);
        $event = buildEvent(EventStatus::Published, scheduledAt: '+1 day');

        // Act & Assert
        expect(fn () => $booking->finish($event, new DateTimeImmutable()))->toThrow(EventNotYetPassed::class);
    });
});
