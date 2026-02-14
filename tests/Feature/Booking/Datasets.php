<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingPendingState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

dataset('store_booking_success', [
    'unpaid deposit' => [0, BookingPendingState::$name, 25_000],
    'paid deposit' => [5_000, BookingActiveState::$name, 20_000],
]);

dataset('store_booking_failures', [
    'schedule date is passed' => fn () => [
        ['state' => EventPublishedState::$name, 'scheduled_at' => now()->subYear()],
        'Event scheduling is passed',
    ],
    'no spots available' => fn () => [
        ['state' => EventPublishedState::$name, 'remaining' => 0],
        'Every event sport have been booked',
    ],
    'event not published' => fn () => [
        ['scheduled_at' => now()->copy()->addMonth()],
        'Event unavailable for booking',
    ],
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
        'Unavailable active booking to cancel',
    ],
]);
