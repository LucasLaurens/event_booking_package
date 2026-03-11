<?php

declare(strict_types=1);

use Exception;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\DoneAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventSchedulingInput;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingDoneState;

describe(
    'Finish of a booking once the event has passed',
    function (): void {
        it(
            'fails to finish a booking',
            function (array $eventOverrides, array $bookingOverrides, string $expectedMessage): void {
                // Arrange
                $user = User::factory()->create();
                $event = Event::factory()->for($user, 'owner')->create($eventOverrides);
                $booking = Booking::factory()->for($event, 'event')->for($user, 'user')->create($bookingOverrides);

                // Act + Assert
                $this->expectException(Exception::class);
                $this->expectExceptionMessage($expectedMessage);
                app(DoneAction::class)->handle(
                    new EventSchedulingInput($booking->state, $event->scheduled_at)
                );
            }
        )->with('finish_booking_failures');

        it(
            'successfully passes a booking to done state',
            function (User $user, Event $event, Booking $booking): void {
                // Act
                app(DoneAction::class)->handle(
                    new EventSchedulingInput(
                        $booking->state,
                        $event->scheduled_at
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
