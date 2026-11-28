<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\Statuses\PaymentStatus;

/**
 * A payment as the participant may see it: the provider's reference and raw message stay out.
 */
final readonly class PaymentResponse
{
    public function __construct(
        public string $id,
        public int $bookingId,
        public int $amount,
        public string $currency,
        public PaymentStatus $status,
        public string $provider,
        /** Null while pending. */
        public ?DateTimeImmutable $settledAt,
    ) {
    }

    public static function fromEntity(Payment $payment): self
    {
        return new self(
            id: $payment->id,
            bookingId: $payment->bookingId,
            amount: $payment->amount->cents,
            currency: $payment->currency,
            status: $payment->getStatus(),
            provider: $payment->provider,
            settledAt: $payment->getSettledAt(),
        );
    }
}
