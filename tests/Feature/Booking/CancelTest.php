<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingStateInput;
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelAction;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingCancelledState;

describe('Cancel an event booking', function (): void {
    it('successfully cancels an event booking', function (array $eventOverrides, array $bookingOverrides): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($owner, 'owner')
            ->create($eventOverrides);
        /** @var Booking $booking */
        $booking = Booking::factory()
            ->for($event, 'event')
            ->for($user, 'user')
            ->create($bookingOverrides);

        // Act
        app(CancelAction::class)->handle(
            new BookingStateInput(
                $booking->state,
            )
        );

        // Assert
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', [
            'total' => $bookingOverrides['total'],
            'remaining' => $bookingOverrides['remaining'],
            'state' => BookingCancelledState::$name,
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);
    })->with('cancel_booking_success');

    it('fails to cancel an event booking', function (array $eventOverrides, array $bookingOverrides, string $expectedMessage): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        /** @var User $user */
        $user = User::factory()->create();
        /** @var Event $event */
        $event = Event::factory()
            ->for($owner, 'owner')
            ->create($eventOverrides);
        /** @var Booking $booking */
        $booking = Booking::factory()
            ->for($event, 'event')
            ->for($user, 'user')
            ->create($bookingOverrides);

        // Act + Assert
        $this->expectException(Exception::class);
        $this->expectExceptionMessage($expectedMessage);
        app(CancelAction::class)->handle(
            new BookingStateInput(
                $booking->state,
            )
        );
    })->with('cancel_booking_failures');
});
