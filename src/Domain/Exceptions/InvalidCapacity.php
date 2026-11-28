<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class InvalidCapacity extends EventBookingException
{
    public static function becauseBelowBookings(int $spots, int $takenSpots): self
    {
        return new self(sprintf('The capacity cannot drop to %d: %d spots are already taken.', $spots, $takenSpots));
    }

    public static function becauseBelowOne(int $spots): self
    {
        return new self(sprintf('An event offers at least one spot, %d given.', $spots));
    }

    public static function becauseAboveMaximum(int $spots, int $max): self
    {
        return new self(sprintf('An event offers at most %d spots, %d given.', $max, $spots));
    }
}
