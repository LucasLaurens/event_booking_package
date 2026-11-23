<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Booking\{Store\EventBookingStoringInput, Store\StoreAction};
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Store an event booking', function (): void {
    it(
        'successfully register an event booking',
        /**
         * @throws Throwable
         */
        function (Event $event, User $user, int $total, string $expectedState): void {
            // Arrange
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $total,
            );

            // Act
            app(StoreAction::class)->handle($storingInput);

            // Assert
            $this->assertDatabaseCount('events', 1);
            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'threshold' => $event->threshold,
                'remaining' => $event->threshold - 1,
            ]);
            $this->assertDatabaseCount('bookings', 1);
            $this->assertDatabaseHas('bookings', [
                'total' => $total,
                'remaining' => $event->price - $total,
                'state' => $expectedState,
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
        }
    )->with('store_booking_success');

    it(
        'fails to book an event',
        /**
         * @throws Throwable
         */
        function (Event $event, User $user, string $expectedMessage): void {
            // Arrange
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $event->price,
            );

            // Act + Assert
            $this->expectException(Exception::class);
            $this->expectExceptionMessage($expectedMessage);
            app(StoreAction::class)->handle($storingInput);
        }
    )->with('store_booking_failures');
});
