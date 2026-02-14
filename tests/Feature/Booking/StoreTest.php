<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\UseCases\Booking\{Store\EventBookingStoringInput, Store\StoreAction};
use LucasLaurens\EventBooking\Domain\Entities\{Event, User};
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Store an event booking', function (): void {
    it(
        'successfully register an event booking',
        /**
         * @throws Throwable
         */
        function (int $total, string $expectedState, int $expectedRemaining): void {
            // Arrange
            /** @var User $owner */
            $owner = User::factory()->create();
            /** @var User $user */
            $user = User::factory()->create();
            /** @var Event $event */
            $event = Event::factory()
                ->for($owner, 'owner')
                ->create([
                    'state' => EventPublishedState::$name,
                    'price' => 25_000,
                    'deposit' => 5_000,
                ]);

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
                'remaining' => $expectedRemaining,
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
        function (array $eventOverrides, string $expectedMessage): void {
            // Arrange
            /** @var User $owner */
            $owner = User::factory()->create();
            /** @var User $user */
            $user = User::factory()->create();
            /** @var Event $event */
            $event = Event::factory()
                ->for($owner, 'owner')
                ->create($eventOverrides);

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
