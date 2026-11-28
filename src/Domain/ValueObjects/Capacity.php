<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

use LucasLaurens\EventBooking\Domain\Exceptions\InvalidCapacity;

/**
 * How many spots an event offers.
 */
final readonly class Capacity
{
    public const MIN_SPOTS = 1;

    /** Far above any real venue, far below the 32-bit columns holding the spots. */
    public const MAX_SPOTS = 1_000_000;

    private function __construct(
        public int $spots,
    ) {
    }

    public static function ofSpots(int $spots): self
    {
        if ($spots < self::MIN_SPOTS) {
            throw InvalidCapacity::becauseBelowOne($spots);
        }

        if ($spots > self::MAX_SPOTS) {
            throw InvalidCapacity::becauseAboveMaximum($spots, self::MAX_SPOTS);
        }

        return new self($spots);
    }
}
