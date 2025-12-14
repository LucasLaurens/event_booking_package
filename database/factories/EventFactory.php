<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Support\Arr;
use LucasLaurens\EventBooking\Enums\EventStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Models\{Event, User};

final class EventFactory extends Factory
{
    /** @var class-string<Event> */
    protected $model = Event::class;


    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => implode(' ', fake()->words()),
            'description' => fake()->sentence(),
            'scheduled_at' => now()->copy()->addDays(rand(5, 10)),
            'price' => rand(2_500, 5_000),
            'has_deposit' => 1,
            'deposit' => rand(1_000, 1_500),
            'status' => Arr::random(EventStatus::cases())->value,
            'owner_id' => User::factory(),
        ];
    }

}
