<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface UnsentRefundsMustBeRequested
{
    /**
     * @return int how many refunds the provider accepted
     */
    public function handle(SystemActor $system): int;
}
