<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class PaymentNotStartable extends EventBookingException
{
    public static function becauseBookingNotPending(int $bookingId, string $status): self
    {
        return new self(sprintf('Booking #%d waits for no payment: it is %s.', $bookingId, $status));
    }

    public static function becauseBookingExpired(int $bookingId): self
    {
        return new self(sprintf('Booking #%d waits for no payment: its deposit was not paid in time.', $bookingId));
    }

    public static function becauseNoDepositAsked(int $eventId): self
    {
        return new self(sprintf('Event #%d asks no deposit.', $eventId));
    }
}
