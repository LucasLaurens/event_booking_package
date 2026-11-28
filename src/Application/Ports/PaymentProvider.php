<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * Where money moves. The host implements it for the provider it chose and plugs it in through
 * `event-booking.payment_provider`; the host reports outcomes later through the actions.
 */
interface PaymentProvider
{
    /**
     * Recorded on every payment and refund; provider references are unique per name.
     */
    public function name(): string;

    /**
     * Asks the provider to collect a payment. Throw on any provider error: the package marks
     * the payment failed and tells the participant the provider is unavailable.
     */
    public function startPayment(PaymentRequest $request): PaymentHandle;

    /**
     * Must never refund twice for the same refund id, however long ago the first request was.
     * The outcome is reported later by the host.
     */
    public function requestRefund(RefundRequest $request): void;
}
