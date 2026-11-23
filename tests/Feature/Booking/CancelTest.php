<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Exceptions\NotBookingParty;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Booking;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Tests\Fixtures\User;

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
        app(CancelAction::class)->handle(UserActor::ofUser($user->id), $booking->id);

        // Assert
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', [
            'total' => $bookingOverrides['total'],
            'remaining' => $bookingOverrides['remaining'],
            'state' => BookingStatus::Cancelled->value,
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);
    })->with('cancel_booking_success');

    it('fails to cancel an event booking', function (array $eventOverrides, array $bookingOverrides, string $expectedException): void {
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

        // Act & Assert
        expect(fn () => app(CancelAction::class)->handle(UserActor::ofUser($user->id), $booking->id))->toThrow($expectedException);
    })->with('cancel_booking_failures');

    it('refuses a cancellation from someone unrelated to the booking', function (): void {
        // Arrange
        $booking = Booking::factory()->create(['state' => BookingStatus::Active]);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(fn () => app(CancelAction::class)->handle(UserActor::ofUser($stranger->id), $booking->id))
            ->toThrow(NotBookingParty::class);
    });
});
