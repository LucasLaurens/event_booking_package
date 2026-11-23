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

    private function __construct(
        public int $spots,
    ) {
    }

    public static function ofSpots(int $spots): self
    {
        if ($spots < self::MIN_SPOTS) {
            throw InvalidCapacity::becauseBelowOne($spots);
        }

        return new self($spots);
    }
}
