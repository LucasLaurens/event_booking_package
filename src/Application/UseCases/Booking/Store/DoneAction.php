<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingEventMustBeFinishable
    };
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking\EventBookingRepositoryInterface;

final readonly class DoneAction implements BookingEventMustBeFinishable
{
    public function __construct(
        private EventBookingRepositoryInterface $eventBookingRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventSchedulingInput $scheduleInput): void
    {
        $this->eventBookingRepository->finish($scheduleInput);
    }
}
