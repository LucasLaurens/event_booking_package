<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class InvalidAmount extends EventBookingException
{
    public static function becauseDepositAbovePrice(int $deposit, int $price): self
    {
        return new self(sprintf('The deposit (%d) cannot exceed the price (%d).', $deposit, $price));
    }

    public static function becauseNegative(int $cents): self
    {
        return new self(sprintf('An amount cannot be negative, %d given.', $cents));
    }

    public static function becauseAboveMaximum(int $cents, int $max): self
    {
        return new self(sprintf('An amount holds at most %d, %d given.', $max, $cents));
    }
}
