<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord;

/**
 * Answers the host's `@can` / Gate questions with the very rules the actions enforce.
 */
class BookingPolicy
{
    public function __construct(
        private readonly BookingGateway $bookingGateway,
        private readonly EventGateway $eventGateway,
    ) {
    }

    public function cancel(Authenticatable $user, BookingRecord|BookingResponse $booking): bool
    {
        $entity = $this->bookingGateway->find($booking->id);

        return $entity->isPartyTo(ActorResolver::resolveFrom($user), $this->eventGateway->find($entity->eventId));
    }
}
