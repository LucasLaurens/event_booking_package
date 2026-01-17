<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Spatie\LaravelData\Data;
use LucasLaurens\EventBooking\Domain\Entities\{Event, User};
use Spatie\LaravelData\Attributes\Validation\{Exists, IntegerType, Min, Required};

class EventBookingStoringInput extends Data
{
    public function __construct(
        // todo: cast
        #[
            Required,
            Exists(Event::class)
        ]
        public readonly int $event_id,
        #[
            Required,
            Exists(User::class)
        ]
        public readonly int $user_id,
        #[
            Required,
            IntegerType,
            Min(0)
        ]
        public readonly int $total = 0,
    ) {
    }
}
