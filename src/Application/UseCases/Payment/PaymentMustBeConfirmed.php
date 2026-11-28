<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface PaymentMustBeConfirmed
{
    public function handle(SystemActor $host, string $paymentId, string $providerReference): void;
}
