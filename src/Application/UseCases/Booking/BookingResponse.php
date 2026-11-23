<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;

final readonly class BookingResponse
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $userId,
        public int $total,
        public int $remaining,
        public BookingStatus $state,
    ) {
    }

    public static function fromModel(Booking $booking): self
    {
        return new self(
            id: $booking->id,
            eventId: $booking->event_id,
            userId: $booking->user_id,
            total: $booking->total,
            remaining: $booking->remaining,
            state: $booking->state,
        );
    }
}
