<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;

final readonly class BookingResponse
{
    public function __construct(
        public int $id,
        public int $eventId,
        public ?int $userId,
        public int $amountPaid,
        public int $balance,
        public BookingStatus $status,
    ) {
    }

    public static function fromEntity(Booking $booking): self
    {
        return new self(
            id: $booking->id,
            eventId: $booking->eventId,
            userId: $booking->userId,
            amountPaid: $booking->getAmountPaid()->cents,
            balance: $booking->getBalance()->cents,
            status: $booking->getStatus(),
        );
    }
}
