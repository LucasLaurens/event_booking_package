<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use LucasLaurens\EventBooking\Domain\Entities\Payment;

/**
 * @internal
 */
interface PaymentGateway
{
    public function add(Payment $payment): void;

    public function save(Payment $payment): void;
}
