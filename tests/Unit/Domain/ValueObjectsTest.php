<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidAmount, InvalidCapacity};

describe('Money', function (): void {
    it('holds a non-negative amount in minor units', function (): void {
        // Arrange
        $cents = fake()->numberBetween(0, 100_000);

        // Act
        $money = Money::ofCents($cents);

        // Assert
        expect($money->cents)->toBe($cents);
    });

    it('refuses a negative amount', function (): void {
        // Act & Assert
        expect(fn () => Money::ofCents(-fake()->numberBetween(1, 100_000)))->toThrow(InvalidAmount::class);
    });

    it('holds up to the largest amount the storage columns accept', function (): void {
        // Act & Assert
        expect(Money::ofCents(Money::MAX_CENTS)->cents)->toBe(Money::MAX_CENTS)
            ->and(fn () => Money::ofCents(Money::MAX_CENTS + fake()->numberBetween(1, 100_000)))->toThrow(InvalidAmount::class);
    });

    it('subtracts an amount', function (): void {
        // Act & Assert
        expect(Money::ofCents(25_000)->subtract(Money::ofCents(5_000))->cents)->toBe(20_000);
    });

    it('compares amounts', function (): void {
        // Act & Assert
        expect(Money::ofCents(5_000)->equals(Money::ofCents(5_000)))->toBeTrue()
            ->and(Money::ofCents(5_000)->equals(Money::ofCents(5_001)))->toBeFalse()
            ->and(Money::ofCents(0)->isZero())->toBeTrue();
    });
});

describe('Capacity', function (): void {
    it('holds at least one spot', function (): void {
        // Arrange
        $spots = fake()->numberBetween(1, 500);

        // Act
        $capacity = Capacity::ofSpots($spots);

        // Assert
        expect($capacity->spots)->toBe($spots);
    });

    it('refuses an event without any spot', function (int $spots): void {
        // Act & Assert
        expect(fn () => Capacity::ofSpots($spots))->toThrow(InvalidCapacity::class);
    })->with(['zero' => 0, 'negative' => -1]);

    it('holds up to its maximum of spots', function (): void {
        // Act & Assert
        expect(Capacity::ofSpots(Capacity::MAX_SPOTS)->spots)->toBe(Capacity::MAX_SPOTS)
            ->and(fn () => Capacity::ofSpots(Capacity::MAX_SPOTS + fake()->numberBetween(1, 100_000)))->toThrow(InvalidCapacity::class);
    });
});
