<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\UserActor;

interface DepositPaymentMustBeStartable
{
    public function handle(UserActor $participant, int $bookingId): StartedPaymentResponse;
}
