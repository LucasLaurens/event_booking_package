<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Dto\Event;

use Carbon\Carbon;
use Spatie\LaravelData\Attributes\WithCast;
use LucasLaurens\EventBooking\Dto\ActionInput;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Attributes\Validation\{
    Date,
    DateFormat,
    IntegerType,
    Max,
    Min,
    Required,
    Sometimes,
    StringType
};

class EventStoringInput extends ActionInput
{
    public function __construct(
        #[
            Required,
            StringType,
            Min(3),
            Max(255),
        ]
        public readonly string $name,
        #[
            Sometimes,
            StringType,
            Min(3),
            Max(255),
        ]
        public readonly ?string $description = null,
        #[WithCast(
            DateTimeInterfaceCast::class,
            format: 'Y-m-d'
        )]
        #[
            Required,
            Date,
            DateFormat('Y-m-d')
        ]
        public readonly ?Carbon $scheduled_at = null,
        #[
            Required,
            IntegerType,
            Min(0)
        ]
        public readonly int $price = 0,
        #[
            Required,
            IntegerType,
            Min(0),
            Max(1)
        ]
        public readonly int $has_deposit = 0,
        #[
            Required,
            IntegerType,
            Min(0),
        ]
        public readonly int $deposit = 0,
        #[
            Required,
            IntegerType,
        ]
        public readonly int $owner_id = 0,
    ) {
    }
}
