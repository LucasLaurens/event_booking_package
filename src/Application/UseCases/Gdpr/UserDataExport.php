<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\UseCases\Payment\{PaymentResponse, RefundResponse};

/**
 * What the package holds about one user, for the host's GDPR access and portability answer.
 */
final readonly class UserDataExport
{
    /**
     * @param list<BookingResponse> $bookings
     * @param list<EventResponse> $ownedEvents
     * @param list<PaymentResponse> $payments of the user's bookings
     * @param list<RefundResponse> $refunds of those payments
     */
    public function __construct(
        public array $bookings,
        public array $ownedEvents,
        public array $payments,
        public array $refunds,
    ) {
    }
}
