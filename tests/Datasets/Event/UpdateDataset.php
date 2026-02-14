<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;

dataset('update_event_success', [
    'default update' => fn () => [
        [
            'name' => implode(' ', fake()->words()),
            'scheduled_at' => $scheduledAt = now()->copy()->addDays(rand(5, 10)),
            'price' => rand(2_500, 5_000),
            'state' => EventDraftState::$name,
            'deposit' => rand(1_000, 1_500),
            'threshold' => 10,
            'remaining' => 10,
            'description' => fake()->sentence(),
        ],
        [
            'name' => implode(' ', fake()->words()),
            'scheduled_at' => $scheduledAt->copy()->addDays(rand(5, 10)),
            'price' => rand(2_500, 5_000),
            'threshold' => 15,
            'remaining' => 15,
        ],
    ],
]);
