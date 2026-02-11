<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event\Update;

use Carbon\Carbon;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Attributes\Validation\{Date,
    DateFormat,
    IntegerType,
    LessThan,
    Max,
    Min,
    Required,
    RequiredIf,
    Sometimes,
    StringType};

class EventUpdatingInput extends Data
{
    public function __construct(
        #[
            Required,
            IntegerType,
            Min(1)
        ]
        public readonly int $id,
        #[
            Sometimes,
            Required,
            StringType,
            Min(3),
            Max(255),
        ]
        public readonly string $name,
        #[WithCast(
            DateTimeInterfaceCast::class,
            format: 'Y-m-d H:i'
        )]
        #[
            Sometimes,
            Required,
            Date,
            DateFormat('Y-m-d H:i')
        ]
        public readonly Carbon $scheduled_at,
        #[
            Sometimes,
            Required,
            IntegerType,
            Min(0)
        ]
        public readonly int $price = 0,
        #[
            Sometimes,
            Required,
            IntegerType,
            Min(0),
            Max(1)
        ]
        public readonly int $has_deposit = 0,
        #[
            Sometimes,
            RequiredIf('has_deposit'),
            LessThan('price'),
            IntegerType,
            Min(0),
        ]
        public readonly int $deposit = 0,
        #[
            Required,
            IntegerType,
            Min(1),
            Max(100)
        ]
        public readonly int $threshold = 1,
        #[
            Required,
            IntegerType,
            Min(0),
            Max(100)
        ]
        public readonly int $remaining = 0,
        #[
            Sometimes,
            StringType,
            Min(3),
            Max(255),
        ]
        public readonly ?string $description = null,
    ) {
    }
}
