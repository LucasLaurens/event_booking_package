<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class PastEventNotPublishable extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d cannot be published: its date has already passed. Move it to a future date first.', $eventId));
    }
}
