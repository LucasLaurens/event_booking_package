<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking\EventBookingRepositoryInterface;

readonly class CancelAction implements BookingStateMustBeMutable
{
    public function __construct(
        private EventBookingRepositoryInterface $eventBookingRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(BookingStateInput $input): void
    {
        $this->eventBookingRepository->cancel($input);
    }
}
