<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use RuntimeException;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * A provider that is down: every request fails with the given message.
 */
final readonly class UnavailablePaymentProvider implements PaymentProvider
{
    public function __construct(
        private string $name,
        private string $errorMessage,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        throw new RuntimeException($this->errorMessage);
    }

    public function requestRefund(RefundRequest $request): void
    {
        throw new RuntimeException($this->errorMessage);
    }
}
