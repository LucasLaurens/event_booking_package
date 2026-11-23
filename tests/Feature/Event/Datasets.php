<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

dataset('store_event_success', [
    'new event' => function () {
        $owner = User::factory()->create();

        return [
            $owner,
            implode(' ', fake()->words()),
            now()->copy()->addDays(fake()->numberBetween(5, 10)),
            fake()->numberBetween(2_500, 5_000),
            fake()->numberBetween(1_000, 1_500),
            10,
            10,
            fake()->sentence(),
        ];
    },
]);

dataset('update_event_success', [
    'update owner event' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create([
                'name' => implode(' ', fake()->words()),
                'scheduled_at' => $scheduledAt = now()->copy()->addDays(fake()->numberBetween(5, 10)),
                'price' => fake()->numberBetween(2_500, 5_000),
                'state' => EventDraftState::$name,
                'deposit' => fake()->numberBetween(1_000, 1_500),
                'threshold' => 10,
                'remaining' => 10,
                'description' => fake()->sentence(),
            ]);

        return [
            $event,
            $user,
            [
                'name' => implode(' ', fake()->words()),
                'description' => fake()->sentence(),
                'scheduled_at' => $scheduledAt->copy()->addDays(fake()->numberBetween(5, 10)),
                'price' => fake()->numberBetween(2_500, 5_000),
                'deposit' => fake()->numberBetween(500, 2_000),
                'threshold' => 15,
                'remaining' => 15,
            ],
        ];
    },
]);

dataset('close_event_success', [
    'published event' => function () {
        $user = User::factory()->create();

        return Event::factory()
            ->for($user, 'owner')
            ->create(['state' => EventPublishedState::$name]);
    },
]);

dataset('publish_event_success', [
    'draft event' => function () {
        $user = User::factory()->create();

        return Event::factory()
            ->for($user, 'owner')
            ->create();
    },
]);
