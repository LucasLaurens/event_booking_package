<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

/**
 * Why the package hands money back.
 */
enum RefundCause: string
{
    /** The booking was cancelled with a refund due. */
    case BookingCancelled = 'booking_cancelled';

    /** A payment succeeded on a booking already paid or cancelled. */
    case PaymentNotNeeded = 'payment_not_needed';

    /** A new attempt for a refund that failed. */
    case Retry = 'retry';
}
