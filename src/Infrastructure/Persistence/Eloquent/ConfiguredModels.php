<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventQueryBuilder, EventRecord};

/**
 * Resolves the Eloquent models a host may replace through `event-booking.models`.
 */
final readonly class ConfiguredModels
{
    public function queryEvents(): EventQueryBuilder
    {
        /** @var class-string<EventRecord> $eventClass */
        $eventClass = config('event-booking.models.event');

        return $eventClass::query();
    }

    /**
     * @return Builder<BookingRecord>
     */
    public function queryBookings(): Builder
    {
        /** @var class-string<BookingRecord> $bookingClass */
        $bookingClass = config('event-booking.models.booking');

        return $bookingClass::query();
    }

    /**
     * The ids of the bookings the user made, as a subquery.
     *
     * @return Builder<BookingRecord>
     */
    public function queryBookingIdsOf(int $userId): Builder
    {
        return $this->queryBookings()->select('id')->where('user_id', $userId);
    }
}
