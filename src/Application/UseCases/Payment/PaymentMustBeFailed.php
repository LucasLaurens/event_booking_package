<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;

interface PaymentMustBeFailed
{
    public function handle(SystemActor $host, string $paymentId, PaymentFailureReason $reason, string $rawMessage, ?string $providerReference = null): void;
}
