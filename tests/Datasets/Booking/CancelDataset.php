<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingPendingState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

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
