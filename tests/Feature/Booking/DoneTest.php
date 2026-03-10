<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\DoneAction;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingDoneState;

describe(
    'Finish of a booking once the event has passed',
    function (): void {
        it(
            'successfully passes a booking to done state',
            function (User $user, Event $event, Booking $booking): void {
                // Act
                app(DoneAction::class)->handle(
                    new BookingStateInput(
                        $booking->state,
                    )
                );
                
                // Assert
                $this->assertDatabaseCount('bookings', 1);
                $this->assertDatabaseHas('bookings', [
                    'total' => $booking->total, // 25_000 (25€)
                    'remaining' => $booking->remaining, // 0
                    'state' => BookingDoneState::$name,
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                ]);
            }
        )->with('finish_booking_success');
    }
);
