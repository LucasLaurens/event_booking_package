<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;

/**
 * The payment just started, with the provider's handle for the participant's next step. The handle
 * is only ever returned here: keep it out of logs.
 */
final readonly class StartedPaymentResponse
{
    public function __construct(
        public string $paymentId,
        public PaymentHandle $handle,
    ) {
    }
}
