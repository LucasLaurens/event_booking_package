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

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }
}
