<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventNotYetPassed, InvalidTransition};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

dataset('cancel_booking_success', [
    'paid deposit' => [
        ['state' => EventStatus::Published->value, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 5_000, 'remaining' => 20_000, 'state' => BookingStatus::Active->value],
    ],
]);

dataset('cancel_booking_failures', [
    'unpaid deposit' => [
        ['state' => EventStatus::Published->value, 'price' => 25_000, 'deposit' => 5_000],
        ['state' => BookingStatus::Pending->value],
        InvalidTransition::class,
    ],
]);

dataset('finish_booking_failures', [
    'event not passed yet' => fn () => [
        ['scheduled_at' => now()->addMonth(), 'state' => EventStatus::Published->value, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 25_000, 'remaining' => 0, 'state' => BookingStatus::Active->value],
        EventNotYetPassed::class,
    ],
    'booking not active' => [
        ['scheduled_at' => now()->subMonth(), 'state' => EventStatus::Published->value, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 25_000, 'remaining' => 0, 'state' => BookingStatus::Pending->value],
        InvalidTransition::class,
    ],
]);

dataset('finish_booking_success', [
    'finish active booking event' => function () {
        $user = User::factory()->create();
        /** @var EventRecord $event */
        $event = EventRecord::factory()
            ->for($user, 'owner')
            ->create([
                'scheduled_at' => now()->copy()->subMonth(),
                'state' => EventStatus::Done->value,
                'price' => 25_000,
                'deposit' => 5_000,
            ]);

        $booking = BookingRecord::factory()
            ->for($event, 'event')
            ->for($user, 'user')
            ->create([
                'total' => 25_000,
                'remaining' => 0,
                'state' => BookingStatus::Active->value
            ]);

        return [$user, $event, $booking];
    },
]);
