<?php

declare(strict_types=1);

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
