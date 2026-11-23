<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

final readonly class EventBookingStoringInput
{
    public function __construct(
        public int $eventId,
        public int $userId,
        public int $total = 0,
    ) {
    }
}
