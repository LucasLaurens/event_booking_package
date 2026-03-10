<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingStateInput, BookingStateMustBeMutable};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking\EventBookingRepositoryInterface;

final readonly class DoneAction implements BookingStateMustBeMutable
{
    public function __construct(
        private EventBookingRepositoryInterface $eventBookingRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(BookingStateInput $input): void
    {
        $this->eventBookingRepository->finish($input);
    }
}
