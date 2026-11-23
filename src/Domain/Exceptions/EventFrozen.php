<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class EventFrozen extends EventBookingException
{
    public static function forEvent(int $eventId, string $status): self
    {
        return new self(sprintf('Event #%d is %s and can no longer be changed.', $eventId, $status));
    }
}
