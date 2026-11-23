<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\{Booking, Event, EventQueryBuilder};

/**
 * Resolves the Eloquent models a host may replace through `event-booking.models`.
 */
final readonly class ConfiguredModels
{
    public function queryEvents(): EventQueryBuilder
    {
        /** @var class-string<Event> $eventClass */
        $eventClass = config('event-booking.models.event');

        return $eventClass::query();
    }

    /**
     * @return Builder<Booking>
     */
    public function queryBookings(): Builder
    {
        /** @var class-string<Booking> $bookingClass */
        $bookingClass = config('event-booking.models.booking');

        return $bookingClass::query();
    }
}
