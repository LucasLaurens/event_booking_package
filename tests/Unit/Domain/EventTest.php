<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, InvalidTransition};

function buildEvent(EventStatus $status = EventStatus::Published, int $remaining = 10, string $scheduledAt = '+1 month'): Event
{
    return new Event(
        id: fake()->numberBetween(1, 1_000),
        ownerId: fake()->numberBetween(1, 1_000),
        name: fake()->words(3, true),
        description: fake()->sentence(),
        location: fake()->address(),
        scheduledAt: new DateTimeImmutable($scheduledAt),
        price: Money::ofCents(25_000),
        deposit: Money::ofCents(5_000),
        capacity: Capacity::ofSpots(10),
        remainingSpots: $remaining,
        status: $status,
    );
}

describe('Event', function (): void {
    it('publishes a draft', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft);

        // Act
        $event->publish();

        // Assert
        expect($event->getStatus())->toBe(EventStatus::Published);
    });

    it('refuses to close a draft', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft);

        // Act & Assert
        expect(fn () => $event->close())->toThrow(InvalidTransition::class);
    });

    it('reserves a spot that stays pending while the deposit is unpaid', function (): void {
        // Arrange
        $event = buildEvent(remaining: 10);

        // Act
        $status = $event->reserveSpotFor(Money::zero(), new DateTimeImmutable());

        // Assert
        expect($status)->toBe(BookingStatus::Pending)
            ->and($event->getRemainingSpots())->toBe(9);
    });

    it('reserves an active spot once the exact deposit is paid', function (): void {
        // Arrange
        $event = buildEvent();

        // Act
        $status = $event->reserveSpotFor(Money::ofCents(5_000), new DateTimeImmutable());

        // Assert
        expect($status)->toBe(BookingStatus::Active);
    });

    it('computes the balance left to pay on site', function (): void {
        // Act & Assert
        expect(buildEvent()->computeBalanceAfter(Money::ofCents(5_000))->cents)->toBe(20_000);
    });

    it('refuses a reservation', function (Event $event, Money $paid, string $expectedException): void {
        // Act & Assert
        expect(fn () => $event->reserveSpotFor($paid, new DateTimeImmutable()))->toThrow($expectedException);
    })->with([
        'not published' => fn () => [buildEvent(EventStatus::Draft), Money::zero(), EventNotBookable::class],
        'already passed' => fn () => [buildEvent(scheduledAt: '-1 day'), Money::zero(), EventAlreadyPassed::class],
        'fully booked' => fn () => [buildEvent(remaining: 0), Money::zero(), EventFullyBooked::class],
        'wrong deposit' => fn () => [buildEvent(), Money::ofCents(5_001), DepositMismatch::class],
    ]);
});
