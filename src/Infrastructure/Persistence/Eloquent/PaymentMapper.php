<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Money, PaymentFailureReason};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\PaymentRecord;

/**
 * Data Mapper between the payment entity and its row.
 */
final readonly class PaymentMapper
{
    /**
     * Expects the event id of the booking selected alongside the row.
     */
    public function toEntity(PaymentRecord $record): Payment
    {
        return new Payment(
            id: $record->id,
            bookingId: $record->booking_id,
            eventId: $record->event_id,
            amount: Money::ofCents($record->amount),
            currency: $record->currency,
            provider: $record->provider,
            status: $record->state,
            providerReference: $record->provider_reference,
            failureReason: PaymentFailureReason::tryFrom($record->failure_reason),
            rawMessage: $record->raw_message,
            settledAt: $record->settled_at,
        );
    }

    /**
     * @return array<string, int|string|DateTimeImmutable|null>
     */
    public function toNewAttributes(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'booking_id' => $payment->bookingId,
            'amount' => $payment->amount->cents,
            'currency' => $payment->currency,
            'provider' => $payment->provider,
            ...$this->toChangedAttributes($payment),
        ];
    }

    /**
     * The columns the lifecycle of a payment may change.
     *
     * @return array{state: string, provider_reference: string|null, failure_reason: string, raw_message: string, settled_at: DateTimeImmutable|null}
     */
    public function toChangedAttributes(Payment $payment): array
    {
        return [
            'state' => $payment->getStatus()->value,
            'provider_reference' => $payment->getProviderReference(),
            'failure_reason' => $payment->getFailureReason()->value ?? '',
            'raw_message' => $payment->getRawMessage(),
            'settled_at' => $payment->getSettledAt(),
        ];
    }
}
