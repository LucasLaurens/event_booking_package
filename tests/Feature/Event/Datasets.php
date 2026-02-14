<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

dataset('store_event_success', [
    'default event' => fn () => [
        implode(' ', fake()->words()),
        now()->copy()->addDays(rand(5, 10)),
        rand(2_500, 5_000),
        rand(1_000, 1_500),
        10,
        10,
        fake()->sentence(),
    ],
]);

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

dataset('close_event_success', [
    'published event' => [
        ['state' => EventPublishedState::$name],
    ],
]);
