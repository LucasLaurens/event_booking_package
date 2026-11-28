<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;

/**
 * Data Mapper from the payment entity to its row.
 */
final readonly class PaymentMapper
{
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
