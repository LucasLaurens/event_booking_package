<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\NotEventOwner;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\DoneAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Booking;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;

describe(
    'Finish of a booking once the event has passed',
    function (): void {
        it(
            'fails to finish a booking',
            function (array $eventOverrides, array $bookingOverrides, string $expectedException): void {
                // Arrange
                $user = User::factory()->create();
                $event = Event::factory()->for($user, 'owner')->create($eventOverrides);
                $booking = Booking::factory()->for($event, 'event')->for($user, 'user')->create($bookingOverrides);

                // Act & Assert
                expect(fn () => app(DoneAction::class)->handle(new SystemActor(), $booking->id))->toThrow($expectedException);
            }
        )->with('finish_booking_failures');

        it(
            'successfully passes a booking to done state',
            function (User $user, Event $event, Booking $booking): void {
                // Act
                app(DoneAction::class)->handle(new SystemActor(), $booking->id);

                // Assert
                $this->assertDatabaseCount('bookings', 1);
                $this->assertDatabaseHas('bookings', [
                    'total' => $booking->total, // 25_000 (25€)
                    'remaining' => $booking->remaining, // 0
                    'state' => BookingStatus::Done->value,
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                ]);
            }
        )->with('finish_booking_success');

        it('refuses a finish requested by a participant', function (): void {
            // Arrange
            $event = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDay()]);
            $booking = Booking::factory()->for($event, 'event')->create(['state' => BookingStatus::Active]);

            // Act & Assert
            expect(fn () => app(DoneAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id))
                ->toThrow(NotEventOwner::class);
        });
    }
);
