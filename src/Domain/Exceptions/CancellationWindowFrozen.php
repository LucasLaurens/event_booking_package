<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

/**
 * Participants booked under the window they saw: moving it would change the refund they were promised.
 */
final class CancellationWindowFrozen extends EventBookingException
{
    public static function forEvent(int $eventId): self
    {
        return new self(sprintf('Event #%d already has bookings: its cancellation window can no longer change.', $eventId));
    }
}
