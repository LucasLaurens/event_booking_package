<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidTransition};
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingPendingState;
use LucasLaurens\EventBooking\Domain\States\Event\EventDoneState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

dataset('store_booking_success', [
    'unpaid deposit' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create([
                'state' => EventPublishedState::$name,
                'price' => 25_000,
                'deposit' => 5_000,
            ]);

        return [$event, $user, 0, BookingPendingState::$name];
    },
    'paid deposit' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create([
                'state' => EventPublishedState::$name,
                'price' => 25_000,
                'deposit' => 5_000,
            ]);

        return [$event, $user, 5_000, BookingActiveState::$name];
    },
]);

dataset('store_booking_failures', [
    'schedule date is passed' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create(['state' => EventPublishedState::$name, 'scheduled_at' => now()->subYear()]);

        return [$event, $user, $event->price, EventAlreadyPassed::class];
    },
    'no spots available' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create(['state' => EventPublishedState::$name, 'remaining' => 0]);

        return [$event, $user, $event->deposit, EventFullyBooked::class];
    },
    'event not published' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create(['scheduled_at' => now()->copy()->addMonth()]);

        return [$event, $user, $event->deposit, EventNotBookable::class];
    },
    'paid amount is not the deposit' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create(['state' => EventPublishedState::$name, 'scheduled_at' => now()->copy()->addMonth()]);

        return [$event, $user, $event->deposit + 1, DepositMismatch::class];
    },
]);

dataset('cancel_booking_success', [
    'paid deposit' => [
        ['state' => EventPublishedState::$name, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 5_000, 'remaining' => 20_000, 'state' => BookingActiveState::$name],
    ],
]);

dataset('cancel_booking_failures', [
    'unpaid deposit' => [
        ['state' => EventPublishedState::$name, 'price' => 25_000, 'deposit' => 5_000],
        ['state' => BookingPendingState::$name],
        InvalidTransition::class,
    ],
]);

dataset('finish_booking_failures', [
    'event not passed yet' => fn () => [
        ['scheduled_at' => now()->addMonth(), 'state' => EventPublishedState::$name, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 25_000, 'remaining' => 0, 'state' => BookingActiveState::$name],
        EventNotYetPassed::class,
    ],
    'booking not active' => [
        ['scheduled_at' => now()->subMonth(), 'state' => EventPublishedState::$name, 'price' => 25_000, 'deposit' => 5_000],
        ['total' => 25_000, 'remaining' => 0, 'state' => BookingPendingState::$name],
        InvalidTransition::class,
    ],
]);

dataset('finish_booking_success', [
    'finish active booking event' => function () {
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($user, 'owner')
            ->create([
                'scheduled_at' => now()->copy()->subMonth(),
                'state' => EventDoneState::$name,
                'price' => 25_000,
                'deposit' => 5_000,
            ]);
        
        $booking = Booking::factory()
            ->for($event, 'event')
            ->for($user, 'user')
            ->create([
                'total' => 25_000,
                'remaining' => 0,
                'state' => BookingActiveState::$name
            ]);
        
        return [$user, $event, $booking];
    },
]);
