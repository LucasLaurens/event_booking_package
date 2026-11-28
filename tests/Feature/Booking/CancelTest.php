<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\DomainEvents\BookingCancelled;
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidTransition, NotBookingParty};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

function createBookedEvent(string $startsIn, BookingStatus $state = BookingStatus::Active): BookingRecord
{
    $event = EventRecord::factory()->create([
        'state' => EventStatus::Published,
        'scheduled_at' => now()->modify($startsIn),
        'cancellation_window_hours' => 48,
        'price' => 25_000,
        'deposit' => 5_000,
        'threshold' => 10,
        'remaining' => 9,
    ]);

    $booking = BookingRecord::factory()->for($event, 'event')->create([
        'state' => $state,
        'total' => BookingStatus::Active === $state ? 5_000 : 0,
        'remaining' => BookingStatus::Active === $state ? 20_000 : 25_000,
    ]);

    if (BookingStatus::Active === $state) {
        PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => 5_000]);
    }

    return $booking;
}

describe('Cancel an event booking', function (): void {
    it('refunds a participant who cancels before the window and gives the spot back', function (): void {
        // Arrange
        $booking = createBookedEvent('+5 days');
        $reason = fake()->sentence();

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id, $reason);

        // Assert
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'state' => BookingStatus::Cancelled->value,
            'refund_due' => 5_000,
            'cancellation_reason' => $reason,
        ]);
        $this->assertDatabaseHas('events', ['id' => $booking->event_id, 'remaining' => 10]);
    });

    it('keeps the deposit of a participant who cancels inside the window, and still gives the spot back', function (): void {
        // Arrange
        $booking = createBookedEvent('+1 day');

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 0]);
        $this->assertDatabaseHas('events', ['id' => $booking->event_id, 'remaining' => 10]);
    });

    it('refunds the whole payment when the owner cancels inside the window', function (): void {
        // Arrange
        $booking = createBookedEvent('+1 day');

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->event->owner_id), $booking->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 5_000]);
    });

    it('cancels a pending booking', function (): void {
        // Arrange
        $booking = createBookedEvent('+5 days', BookingStatus::Pending);

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 0]);
    });

    it('tells the host what to refund and to whom', function (): void {
        // Arrange
        EventBus::fake([BookingCancelled::class]);
        $booking = createBookedEvent('+5 days');
        $reason = fake()->sentence();

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id, $reason);

        // Assert
        EventBus::assertDispatched(BookingCancelled::class, fn (BookingCancelled $cancelled): bool => $cancelled->bookingId === $booking->id
            && $cancelled->userId === $booking->user_id
            && 5_000 === $cancelled->refundDueCents
            && $cancelled->reason === $reason);
    });

    it('refuses a cancellation', function (Closure $buildBooking, Closure $resolveActor, string $expectedException): void {
        // Arrange
        $booking = $buildBooking();

        // Act & Assert
        expect(fn () => app(CancelBookingAction::class)->handle($resolveActor($booking), $booking->id))->toThrow($expectedException);
    })->with([
        'from someone unrelated' => [fn () => createBookedEvent('+5 days'), fn () => UserActor::ofUser(User::factory()->create()->id), NotBookingParty::class],
        'of a finished booking' => [fn () => createBookedEvent('+5 days', BookingStatus::Done), fn (BookingRecord $booking) => UserActor::ofUser($booking->user_id), InvalidTransition::class],
    ]);
});
