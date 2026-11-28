<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use RuntimeException;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * A provider that refuses the refunds of one payment and accepts, and remembers, every other one.
 */
final class PartlyUnavailablePaymentProvider implements PaymentProvider
{
    /** @var list<RefundRequest> */
    public array $refundRequests = [];

    public function __construct(
        private readonly string $name,
        private readonly string $refusedPaymentReference,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        return new PaymentHandle();
    }

    public function requestRefund(RefundRequest $request): void
    {
        if ($this->refusedPaymentReference === $request->paymentReference) {
            throw new RuntimeException('Provider unavailable for ' . $request->paymentReference);
        }

        $this->refundRequests[] = $request;
    }
}
