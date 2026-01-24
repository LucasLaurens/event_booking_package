<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\{Event, User};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{EventBookingStoringInput, StoreAction};
use LucasLaurens\EventBooking\Domain\Enums\BookingStatus;

describe('Store an event booking', function (): void {
    it(
        /**
         * @throws Throwable
         */
        'successfully register an event booking',
        function (): void {
            // Arrange
            /** @var User $owner */
            $owner = User::factory()->create();
            /** @var User $owner */
            $user = User::factory()->create();
            /** @var Event $owner */
            $event = Event::factory()
                ->for($owner, 'owner')
                ->create();
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $event->price,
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
                'total' => $event->price,
                'status' => BookingStatus::DRAFT->value,
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
        }
    );
});
