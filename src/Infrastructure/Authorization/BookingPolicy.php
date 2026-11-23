<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Booking;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\{BookingMapper, EventMapper};

/**
 * Answers the host's `@can` / Gate questions with the very rules the actions enforce.
 */
final readonly class BookingPolicy
{
    public function __construct(
        private BookingMapper $bookingMapper,
        private EventMapper $eventMapper,
    ) {
    }

    public function cancel(Authenticatable $user, Booking $booking): bool
    {
        return $this->bookingMapper->toEntity($booking)->involves(
            ActorResolver::resolveFrom($user),
            $this->eventMapper->toEntity($booking->event),
        );
    }
}
