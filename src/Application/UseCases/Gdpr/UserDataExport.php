<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;

/**
 * What the package holds about one user, for the host's GDPR access and portability answer.
 */
final readonly class UserDataExport
{
    /**
     * @param list<BookingResponse> $bookings
     * @param list<EventResponse> $ownedEvents
     */
    public function __construct(
        public array $bookings,
        public array $ownedEvents,
    ) {
    }
}
