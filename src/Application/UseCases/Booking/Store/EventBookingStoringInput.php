<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking\Store;

use Spatie\LaravelData\Data;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use Spatie\LaravelData\Attributes\Validation\{Exists, IntegerType, Min, Required};

final class EventBookingStoringInput extends Data
{
    public function __construct(
        #[
            Required,
            Exists(Event::class)
        ]
        public readonly int $event_id,
        #[
            Required,
        ]
        public readonly int $user_id,
        #[
            Required,
            IntegerType,
            Min(0)
        ]
        public readonly int $total = 0
    ) {
    }
}
