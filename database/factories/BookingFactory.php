<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, User};
use LucasLaurens\EventBooking\Domain\States\Booking\BookingPendingState;

class BookingFactory extends Factory
{
    /** @var class-string<Booking> */
    protected $model = Booking::class;


    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_id' => Event::factory(),
            'state' => BookingPendingState::$name,
            'total' => 1_000,
            'remaining' => 0,
        ];
    }
}
