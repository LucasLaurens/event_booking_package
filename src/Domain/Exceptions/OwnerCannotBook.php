<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class OwnerCannotBook extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('The owner of event #%d cannot book it.', $eventId));
    }
}
