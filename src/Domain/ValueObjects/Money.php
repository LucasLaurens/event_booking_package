<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

use LucasLaurens\EventBooking\Domain\Exceptions\InvalidAmount;

/**
 * An amount in minor units (cents) of the currency configured by the host.
 */
final readonly class Money
{
    public const MIN_CENTS = 0;

    /** The largest amount the signed 32-bit `integer` columns store. */
    public const MAX_CENTS = 2_147_483_647;

    private function __construct(
        public int $cents,
    ) {
    }

    public function subtract(self $other): self
    {
        return self::ofCents($this->cents - $other->cents);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isZero(): bool
    {
        return 0 === $this->cents;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public static function ofCents(int $cents): self
    {
        if ($cents < self::MIN_CENTS) {
            throw InvalidAmount::becauseNegative($cents);
        }

        if ($cents > self::MAX_CENTS) {
            throw InvalidAmount::becauseAboveMaximum($cents, self::MAX_CENTS);
        }

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }
}
