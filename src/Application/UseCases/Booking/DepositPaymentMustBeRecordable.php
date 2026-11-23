<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface DepositPaymentMustBeRecordable
{
    public function handle(SystemActor $host, int $bookingId, int $amountInCents): BookingResponse;
}
