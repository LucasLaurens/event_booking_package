<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface StalePaymentsMustBeAbandoned
{
    /**
     * @return int how many payments were abandoned
     */
    public function handle(SystemActor $system): int;
}
