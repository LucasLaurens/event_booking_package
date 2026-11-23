<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Entities\Booking as BookingEntity;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Booking as BookingModel;

/**
 * Data Mapper between the Eloquent booking row and the domain entity.
 */
final readonly class BookingMapper
{
    public function toEntity(BookingModel $model): BookingEntity
    {
        return new BookingEntity(
            id: $model->id,
            eventId: $model->event_id,
            userId: $model->user_id,
            total: Money::ofCents($model->total),
            balance: Money::ofCents($model->remaining),
            status: $model->state,
            cancellationReason: $model->cancellation_reason,
            refundDue: Money::ofCents($model->refund_due),
            createdAt: $model->created_at->toImmutable(),
        );
    }

    /**
     * The columns a domain operation may change on an existing booking.
     *
     * @return array{state: string, total: int, remaining: int, cancellation_reason: string, refund_due: int}
     */
    public function toChangedAttributes(BookingEntity $booking): array
    {
        return [
            'state' => $booking->getStatus()->value,
            'total' => $booking->getTotal()->cents,
            'remaining' => $booking->getBalance()->cents,
            'cancellation_reason' => $booking->getCancellationReason(),
            'refund_due' => $booking->getRefundDue()->cents,
        ];
    }

    /**
     * Public so a host can present a booking it queried itself.
     */
    public function toResponse(BookingModel $model): BookingResponse
    {
        return BookingResponse::fromEntity($this->toEntity($model));
    }
}
