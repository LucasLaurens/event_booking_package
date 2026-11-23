<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class NotEventOwner extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Only the owner of event #%d may do this.', $eventId));
    }
}
