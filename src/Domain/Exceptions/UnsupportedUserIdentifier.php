<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * Owners and participants are stored under an integer key: any other identifier would point at the wrong user.
 */
final class UnsupportedUserIdentifier extends EventBookingException
{
    public static function ofType(string $type): self
    {
        return new self(sprintf('A user identifier must be an integer or a string of digits, %s given.', $type));
    }
}
