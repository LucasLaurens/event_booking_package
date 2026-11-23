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
        public ?int $userId,
        public int $total,
        public int $remaining,
        public BookingStatus $state,
    ) {
    }

    public static function fromEntity(Booking $booking): self
    {
        return new self(
            id: $booking->id,
            eventId: $booking->eventId,
            userId: $booking->userId,
            total: $booking->getTotal()->cents,
            remaining: $booking->getBalance()->cents,
            state: $booking->getStatus(),
        );
    }
}
