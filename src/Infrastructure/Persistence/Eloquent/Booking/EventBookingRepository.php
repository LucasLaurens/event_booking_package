<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking;

use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Entities\{Booking};
use LucasLaurens\EventBooking\Application\UseCases\Booking\EventBookingStoringInput;

class EventBookingRepository implements EventBookingRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventBookingStoringInput $input): void
    {
        DB::transaction(function () use ($input): void {
            /** @var array<string, mixed> $eventBookingAttributeToStore */
            $eventBookingAttributeToStore = $input->all();
            Booking::query()->create($eventBookingAttributeToStore);
        });
    }
}
