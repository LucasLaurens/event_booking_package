<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\Gateways\BookingGateway;

final readonly class EloquentBookingGateway implements BookingGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private BookingMapper $mapper,
    ) {
    }

    public function create(int $eventId, int $userId, Money $total, Money $balance, BookingStatus $status): Booking
    {
        $model = $this->models->queryBookings()->make();
        $model->forceFill([
            'event_id' => $eventId,
            'user_id' => $userId,
            'total' => $total->cents,
            'remaining' => $balance->cents,
            'state' => $status,
        ])->save();

        return $this->mapper->toEntity($model);
    }

    public function findForUpdate(int $bookingId): Booking
    {
        return $this->mapper->toEntity($this->models->queryBookings()->lockForUpdate()->findOrFail($bookingId));
    }

    public function save(Booking $booking): void
    {
        $this->models->queryBookings()->whereKey($booking->id)->update($this->mapper->toChangedAttributes($booking));
    }
}
