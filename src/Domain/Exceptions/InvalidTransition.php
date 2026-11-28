<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class InvalidTransition extends EventBookingException
{
    public static function forEvent(int $eventId, string $from, string $to): self
    {
        return new self(sprintf('Event #%d cannot move from "%s" to "%s".', $eventId, $from, $to));
    }

    public static function forPayment(string $paymentId, string $from, string $to): self
    {
        return new self(sprintf('Payment %s cannot move from "%s" to "%s".', $paymentId, $from, $to));
    }

    public static function forRefund(string $refundId, string $from, string $to): self
    {
        return new self(sprintf('Refund %s cannot move from "%s" to "%s".', $refundId, $from, $to));
    }

    public static function forBooking(int $bookingId, string $from, string $to): self
    {
        return new self(sprintf('Booking #%d cannot move from "%s" to "%s".', $bookingId, $from, $to));
    }
}
