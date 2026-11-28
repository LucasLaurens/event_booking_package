<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\RefundRecord;

/**
 * Data Mapper between the refund entity and its row.
 */
final readonly class RefundMapper
{
    /**
     * Expects the payment reference, booking id and event id selected alongside the row.
     */
    public function toEntity(RefundRecord $record): Refund
    {
        return new Refund(
            id: $record->id,
            paymentId: $record->payment_id,
            paymentReference: $record->payment_reference,
            bookingId: $record->booking_id,
            eventId: $record->event_id,
            amount: Money::ofCents($record->amount),
            currency: $record->currency,
            provider: $record->provider,
            cause: $record->cause,
            status: $record->state,
            requestedAt: $record->requested_at,
        );
    }

    /**
     * @return array<string, int|string|DateTimeImmutable|null>
     */
    public function toNewAttributes(Refund $refund): array
    {
        return [
            'id' => $refund->id,
            'payment_id' => $refund->paymentId,
            'amount' => $refund->amount->cents,
            'currency' => $refund->currency,
            'provider' => $refund->provider,
            'cause' => $refund->cause->value,
            'raw_message' => '',
            ...$this->toChangedAttributes($refund),
        ];
    }

    /**
     * The columns the lifecycle of a refund may change.
     *
     * @return array{state: string, requested_at: DateTimeImmutable|null}
     */
    public function toChangedAttributes(Refund $refund): array
    {
        return [
            'state' => $refund->getStatus()->value,
            'requested_at' => $refund->getRequestedAt(),
        ];
    }
}
