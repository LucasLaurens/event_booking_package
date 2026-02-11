<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking\EventBookingRepositoryInterface;

readonly class StoreAction implements EventBookingMustBeStorable
{
    public function __construct(
        private EventBookingRepositoryInterface $eventBookingRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventBookingStoringInput $input): void
    {
        $this->eventBookingRepository->store($input);
    }
}
