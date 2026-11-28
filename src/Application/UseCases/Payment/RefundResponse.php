<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;

/**
 * A refund as the participant may see it: the provider's reference and raw message stay out.
 */
final readonly class RefundResponse
{
    public function __construct(
        public string $id,
        public string $paymentId,
        public int $amount,
        public string $currency,
        public RefundStatus $status,
        public string $provider,
        /** Null until the provider accepted the request. */
        public ?DateTimeImmutable $requestedAt,
        /** Null while pending. */
        public ?DateTimeImmutable $settledAt,
    ) {
    }

    public static function fromEntity(Refund $refund): self
    {
        return new self(
            id: $refund->id,
            paymentId: $refund->paymentId,
            amount: $refund->amount->cents,
            currency: $refund->currency,
            status: $refund->getStatus(),
            provider: $refund->provider,
            requestedAt: $refund->getRequestedAt(),
            settledAt: $refund->getSettledAt(),
        );
    }
}
