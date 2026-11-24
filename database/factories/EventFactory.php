<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

final class EventFactory extends Factory
{
    /** @var class-string<EventRecord> */
    protected $model = EventRecord::class;


    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => implode(' ', fake()->words()),
            'description' => fake()->sentence(),
            'scheduled_at' => now()->copy()->addDays(fake()->numberBetween(5, 10)),
            'price' => fake()->numberBetween(2_500, 5_000),
            'deposit' => fake()->numberBetween(1_000, 1_500),
            'state' => EventStatus::Draft,
            'threshold' => 10,
            'remaining' => 10,
            'cancellation_window_hours' => fake()->numberBetween(24, 72),
            'pending_expiry_hours' => fake()->numberBetween(12, 48),
            'owner_id' => config('event-booking.user_model')::factory(),
        ];
    }
}
