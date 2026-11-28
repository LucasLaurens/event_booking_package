<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Application\Ports\BookingGateway;
use LucasLaurens\EventBooking\Domain\Exceptions\BookingNotFound;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord;

final readonly class EloquentBookingGateway implements BookingGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private BookingMapper $mapper,
    ) {
    }

    public function create(int $eventId, int $userId, Money $amountPaid, Money $balance, BookingStatus $status): Booking
    {
        $model = $this->models->queryBookings()->make();
        $model->forceFill([
            'event_id' => $eventId,
            'user_id' => $userId,
            'total' => $amountPaid->cents,
            'remaining' => $balance->cents,
            'state' => $status,
        ])->save();

        return $this->mapper->toEntity($model);
    }

    public function find(int $bookingId): Booking
    {
        return $this->mapper->toEntity($this->models->queryBookings()->find($bookingId) ?? throw BookingNotFound::withId($bookingId));
    }

    public function findForUpdate(int $bookingId): Booking
    {
        return $this->mapper->toEntity($this->models->queryBookings()->lockForUpdate()->find($bookingId) ?? throw BookingNotFound::withId($bookingId));
    }

    public function hasOpenBookingFor(int $eventId, int $userId): bool
    {
        return $this->models->queryBookings()
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->whereIn('state', $this->listOpenStateValues())
            ->exists();
    }

    public function findOpenForEvent(int $eventId): array
    {
        return array_values($this->models->queryBookings()
            ->where('event_id', $eventId)
            ->whereIn('state', $this->listOpenStateValues())
            ->lockForUpdate()
            ->get()
            ->map(fn (BookingRecord $model): Booking => $this->mapper->toEntity($model))
            ->all());
    }

    public function findPendingBookingIds(): array
    {
        /** @var list<int> $ids */
        $ids = $this->models->queryBookings()->where('state', BookingStatus::Pending->value)->pluck('id')->all();

        return $ids;
    }

    public function findOpenBookingIdsOfUser(int $userId): array
    {
        /** @var list<int> $ids */
        $ids = $this->models->queryBookings()
            ->where('user_id', $userId)
            ->whereIn('state', $this->listOpenStateValues())
            ->pluck('id')
            ->all();

        return $ids;
    }

    public function findBookingsOfUser(int $userId): array
    {
        return array_values($this->models->queryBookings()
            ->where('user_id', $userId)
            ->get()
            ->map(fn (BookingRecord $model): Booking => $this->mapper->toEntity($model))
            ->all());
    }

    public function unlinkBookingsOf(int $userId): void
    {
        $this->models->queryBookings()->where('user_id', $userId)->update(['user_id' => null, 'cancellation_reason' => '']);
    }

    public function save(Booking $booking): void
    {
        $this->models->queryBookings()->whereKey($booking->id)->update($this->mapper->toChangedAttributes($booking));
    }

    /**
     * @return list<string>
     */
    private function listOpenStateValues(): array
    {
        return array_map(fn (BookingStatus $status): string => $status->value, BookingStatus::listOpen());
    }
}
