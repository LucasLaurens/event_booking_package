<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class NotBookingParty extends EventBookingException
{
    public static function forBooking(int $bookingId): self
    {
        return new self(sprintf('Only the participant of booking #%d or the owner of its event may do this.', $bookingId));
    }
}
