<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{Store\EventBookingStoringInput, Store\StoreAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;

describe('Store an event booking', function (): void {
    it(
        'successfully register an event booking',
        /**
         * @throws Throwable
         */
        function (Event $event, User $user, int $total, BookingStatus $expectedState): void {
            // Arrange
            $storingInput = new EventBookingStoringInput(
                eventId: $event->id,
                userId: $user->id,
                total: $total,
            );

            // Act
            $response = app(StoreAction::class)->handle($storingInput);

            // Assert
            expect($response)->toBeInstanceOf(BookingResponse::class)
                ->and($response->eventId)->toBe($event->id)
                ->and($response->userId)->toBe($user->id)
                ->and($response->total)->toBe($total)
                ->and($response->state)->toBe($expectedState);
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
                'state' => $expectedState->value,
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
        function (Event $event, User $user, int $total, string $expectedException): void {
            // Arrange
            $storingInput = new EventBookingStoringInput(eventId: $event->id, userId: $user->id, total: $total);

            // Act & Assert
            expect(fn () => app(StoreAction::class)->handle($storingInput))->toThrow($expectedException);
        }
    )->with('store_booking_failures');
});
