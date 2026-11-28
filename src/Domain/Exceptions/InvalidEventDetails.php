<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class InvalidEventDetails extends EventBookingException
{
    public static function becauseNameLength(int $length, int $min, int $max): self
    {
        return new self(sprintf('An event name holds %d to %d characters, %d given.', $min, $max, $length));
    }

    public static function becauseTextTooLong(string $field, int $max): self
    {
        return new self(sprintf('The event %s holds at most %d characters.', $field, $max));
    }

    public static function becausePendingExpiryTooShort(int $hours, int $min): self
    {
        return new self(sprintf('An unpaid booking stays pending at least %d hour(s), %d given.', $min, $hours));
    }

    public static function becauseNegativeWindow(int $hours): self
    {
        return new self(sprintf('A cancellation window cannot be negative, %d given.', $hours));
    }

    public static function becauseWindowTooLong(int $hours, int $max): self
    {
        return new self(sprintf('A cancellation window lasts at most %d hours, %d given.', $max, $hours));
    }

    public static function becausePendingExpiryTooLong(int $hours, int $max): self
    {
        return new self(sprintf('An unpaid booking stays pending at most %d hours, %d given.', $max, $hours));
    }
}
