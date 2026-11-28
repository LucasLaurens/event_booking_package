<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface RefundMustBeRetried
{
    /**
     * @return string the id of the new refund
     */
    public function handle(SystemActor $host, string $refundId): string;
}
