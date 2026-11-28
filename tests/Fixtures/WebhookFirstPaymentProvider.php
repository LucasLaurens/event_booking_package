<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use Closure;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * A provider whose webhook lands before its answer: every request first runs the given webhook, which
 * may settle the payment or refund, then throw as the answer.
 */
final readonly class WebhookFirstPaymentProvider implements PaymentProvider
{
    /**
     * @param Closure(PaymentRequest|RefundRequest): void $webhook
     */
    public function __construct(
        private string $name,
        private Closure $webhook,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        ($this->webhook)($request);

        return new PaymentHandle();
    }

    public function requestRefund(RefundRequest $request): void
    {
        ($this->webhook)($request);
    }
}
