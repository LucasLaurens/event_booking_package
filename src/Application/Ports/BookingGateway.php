<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;

/**
 * @internal
 */
interface BookingGateway
{
    public function create(int $eventId, int $userId, Money $amountPaid, Money $balance, BookingStatus $status): Booking;

    public function find(int $bookingId): Booking;

    /**
     * Loads the booking and keeps it locked until the surrounding transaction ends.
     */
    public function findForUpdate(int $bookingId): Booking;

    /**
     * Whether the user still holds a pending or active booking on the event.
     */
    public function hasOpenBookingFor(int $eventId, int $userId): bool;

    /**
     * The pending and active bookings of an event, locked until the surrounding transaction ends.
     *
     * @return list<Booking>
     */
    public function findOpenForEvent(int $eventId): array;

    /**
     * @return list<int>
     */
    public function findPendingBookingIds(): array;

    /**
     * @return list<int>
     */
    public function findOpenBookingIdsOfUser(int $userId): array;

    /**
     * @return list<Booking>
     */
    public function findBookingsOfUser(int $userId): array;

    /**
     * Unlinks the user from every booking they made and empties the reasons they wrote (ADR 0003).
     */
    public function anonymiseBookingsOf(int $userId): void;

    public function save(Booking $booking): void;
}
