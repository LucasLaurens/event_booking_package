<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Payments;

use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * The default provider, for hosts collecting money offline: nothing is sent anywhere, and the host
 * reports each outcome itself once the money was received or handed back.
 */
final readonly class ManualPaymentProvider implements PaymentProvider
{
    public const NAME = 'manual';

    public function name(): string
    {
        return self::NAME;
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        return new PaymentHandle();
    }

    public function requestRefund(RefundRequest $request): void
    {
    }
}
