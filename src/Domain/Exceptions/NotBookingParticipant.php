<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class NotBookingParticipant extends EventBookingException
{
    public static function forBooking(int $bookingId): self
    {
        return new self(sprintf('Only the participant of booking #%d may do this.', $bookingId));
    }
}
