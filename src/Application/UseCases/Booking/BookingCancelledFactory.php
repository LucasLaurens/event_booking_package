<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Events\BookingCancelled;

/**
 * One place builds the cancellation announcement, whether the booking was cancelled alone or with its event.
 */
final readonly class BookingCancelledFactory
{
    public static function createFrom(Booking $booking): BookingCancelled
    {
        return new BookingCancelled(
            bookingId: $booking->id,
            eventId: $booking->eventId,
            userId: $booking->userId,
            refundDueCents: $booking->getRefundDue()->cents,
            reason: $booking->getCancellationReason(),
        );
    }
}
