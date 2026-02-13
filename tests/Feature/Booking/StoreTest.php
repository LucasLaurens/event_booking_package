<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{Store\EventBookingStoringInput, Store\StoreAction};
use LucasLaurens\EventBooking\Domain\Entities\{Event, User};
use LucasLaurens\EventBooking\Domain\States\Booking\BookingPendingState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Store an event booking', function (): void {
    it(
        /**
         * @throws Throwable
         */
        'successfully register an event booking with an unpaid deposit',
        function (): void {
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
                    'price' => 25_000, // 25€
                    'deposit' => 5_000, // 5€
                ]);

            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $total = 0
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
                'remaining' => $event->price,
                'state' => BookingPendingState::$name,
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
        }
    );
    
    it(
    /**
     * @throws Throwable
     */
        'successfully register an event booking with a paid deposit',
        function (): void {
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
                    'price' => 25_000, // 25€
                    'deposit' => $deposit = 5_000, // 5€
                ]);
            
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $total = $deposit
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
                'total' => $deposit,
                'remaining' => $event->price - $total,
                'state' => BookingActiveState::$name,
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
        }
    );
    
    it(
        /**
         * @throws Throwable
         */
        'fails to book an event when schedule date is passed',
        function (): void {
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
                    'scheduled_at' => now()->subYear(),
                ]);
            
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $event->price,
            );
            
            // Act + Assert
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Event scheduling is passed');
            app(StoreAction::class)->handle($storingInput);
        }
    );
    
    it(
    /**
     * @throws Throwable
     */
        'fails to book an event when no spot are available anymore',
        function (): void {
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
                    'remaining' => 0,
                ]);
            
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $event->price,
            );
            
            // Act + Assert
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Every event sport have been booked');
            app(StoreAction::class)->handle($storingInput);
        }
    );
    
    it(
        /**
         * @throws Throwable
         */
        'fails to book an event when this one is not published yet',
        function (): void {
            // Arrange
            /** @var User $owner */
            $owner = User::factory()->create();
            /** @var User $user */
            $user = User::factory()->create();
            /** @var Event $event */
            $event = Event::factory()
                ->for($owner, 'owner')
                ->create(['scheduled_at' => now()->copy()->addMonth()]);
            
            $storingInput = new EventBookingStoringInput(
                $event->id,
                $user->id,
                $event->price,
            );
            
            // Act + Assert
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Event unavailable for booking');
            app(StoreAction::class)->handle($storingInput);
        }
    );
});
