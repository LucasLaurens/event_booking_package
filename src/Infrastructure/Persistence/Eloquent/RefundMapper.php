<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Money, RefundFailureReason};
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
            providerReference: $record->provider_reference,
            failureReason: RefundFailureReason::tryFrom($record->failure_reason),
            rawMessage: $record->raw_message,
            settledAt: $record->settled_at,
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
            'requested_at' => $refund->getRequestedAt(),
            ...$this->toChangedAttributes($refund),
        ];
    }

    /**
     * The columns the lifecycle of a refund may change. Leaves out requested_at, which only
     * RefundGateway::markRequested() writes, so saving a refund never undoes it.
     *
     * @return array{state: string, provider_reference: string|null, failure_reason: string, raw_message: string, settled_at: DateTimeImmutable|null}
     */
    public function toChangedAttributes(Refund $refund): array
    {
        return [
            'state' => $refund->getStatus()->value,
            'provider_reference' => $refund->getProviderReference(),
            'failure_reason' => $refund->getFailureReason()->value ?? '',
            'raw_message' => $refund->getRawMessage(),
            'settled_at' => $refund->getSettledAt(),
        ];
    }
}
