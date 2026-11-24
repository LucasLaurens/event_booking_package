<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

final class BookingFactory extends Factory
{
    /** @var class-string<BookingRecord> */
    protected $model = BookingRecord::class;


    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => config('event-booking.user_model')::factory(),
            'event_id' => EventRecord::factory(),
            'state' => BookingStatus::Pending,
            'total' => 1_000,
            'remaining' => 0,
        ];
    }
}
