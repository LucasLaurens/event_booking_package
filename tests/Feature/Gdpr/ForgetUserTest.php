<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\ForgetUserAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};

/**
 * @param array<string, mixed> $eventAttributes
 * @param array<string, mixed> $bookingAttributes
 */
function createBookingOf(User $participant, array $eventAttributes, array $bookingAttributes): BookingRecord
{
    $event = EventRecord::factory()->create([
        'state' => EventStatus::Published,
        'cancellation_window_hours' => 48,
        'price' => 25_000,
        'deposit' => 5_000,
        'threshold' => 10,
        'remaining' => 9,
        ...$eventAttributes,
    ]);

    $booking = BookingRecord::factory()->for($event, 'event')->for($participant, 'user')->create($bookingAttributes);

    if (BookingStatus::Active === $booking->state) {
        PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => $booking->total]);
    }

    return $booking;
}

describe('Forget a participant', function (): void {
    it('cancels their upcoming bookings with the participant rules and gives the spots back', function (): void {
        // Arrange
        $participant = User::factory()->create();
        $early = createBookingOf($participant, ['scheduled_at' => now()->addWeek()], ['state' => BookingStatus::Active, 'total' => 5_000]);
        $late = createBookingOf($participant, ['scheduled_at' => now()->addDay()], ['state' => BookingStatus::Active, 'total' => 5_000]);

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $early->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 5_000, 'user_id' => null]);
        $this->assertDatabaseHas('bookings', ['id' => $late->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 0, 'user_id' => null]);
        $this->assertDatabaseHas('events', ['id' => $early->event_id, 'remaining' => 10]);
    });

    it('unlinks them from their past bookings and empties the reasons they wrote', function (): void {
        // Arrange
        $participant = User::factory()->create();
        $past = createBookingOf($participant, ['state' => EventStatus::Done, 'scheduled_at' => now()->subMonth()], ['state' => BookingStatus::Done]);
        $cancelled = createBookingOf($participant, ['scheduled_at' => now()->addMonth()], ['state' => BookingStatus::Cancelled, 'cancellation_reason' => fake()->sentence()]);

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $past->id, 'state' => BookingStatus::Done->value, 'user_id' => null]);
        $this->assertDatabaseHas('bookings', ['id' => $cancelled->id, 'user_id' => null, 'cancellation_reason' => '']);
    });

    it('empties the raw provider message of their payments and refunds and keeps the failure reason', function (): void {
        // Arrange
        $participant = User::factory()->create();
        $booking = createBookingOf($participant, ['state' => EventStatus::Done, 'scheduled_at' => now()->subMonth()], ['state' => BookingStatus::Done]);
        $failedPayment = PaymentRecord::factory()->failed()->create(['booking_id' => $booking->id]);
        $paid = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id]);
        $failedRefund = RefundRecord::factory()->failed()->create(['payment_id' => $paid->id]);
        $someoneElsesPayment = PaymentRecord::factory()->failed()->create();

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Assert
        $this->assertDatabaseHas('payments', ['id' => $failedPayment->id, 'raw_message' => '', 'failure_reason' => $failedPayment->failure_reason]);
        $this->assertDatabaseHas('refunds', ['id' => $failedRefund->id, 'raw_message' => '', 'failure_reason' => $failedRefund->failure_reason]);
        $this->assertDatabaseHas('payments', ['id' => $someoneElsesPayment->id, 'raw_message' => $someoneElsesPayment->raw_message]);
    });
});

describe('Forget an owner', function (): void {
    it('deletes their drafts, closes their upcoming events with refunds and unlinks them from the finished ones', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $draft = EventRecord::factory()->for($owner, 'owner')->create(['state' => EventStatus::Draft]);
        $upcoming = EventRecord::factory()->for($owner, 'owner')->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeek()]);
        $booked = BookingRecord::factory()->for($upcoming, 'event')->create(['state' => BookingStatus::Active, 'total' => 5_000]);
        $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booked->id, 'amount' => 5_000]);
        $finished = EventRecord::factory()->for($owner, 'owner')->create(['state' => EventStatus::Done, 'scheduled_at' => now()->subMonth(), 'closing_reason' => fake()->sentence()]);

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $owner->id);

        // Assert
        $this->assertDatabaseMissing('events', ['id' => $draft->id]);
        $this->assertDatabaseHas('events', ['id' => $upcoming->id, 'state' => EventStatus::Closed->value, 'owner_id' => null]);
        $this->assertDatabaseHas('bookings', ['id' => $booked->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 5_000]);
        $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'amount' => 5_000]);
        $this->assertDatabaseHas('events', ['id' => $finished->id, 'state' => EventStatus::Done->value, 'owner_id' => null, 'closing_reason' => '']);
    });
});

describe('Deleting a forgotten user', function (): void {
    it('lets the host delete a user once the package forgot them', function (): void {
        // Arrange
        $user = User::factory()->create();
        EventRecord::factory()->for($user, 'owner')->create(['state' => EventStatus::Done, 'scheduled_at' => now()->subMonth()]);
        createBookingOf($user, ['state' => EventStatus::Done, 'scheduled_at' => now()->subMonth()], ['state' => BookingStatus::Done]);
        app(ForgetUserAction::class)->handle(new SystemActor(), $user->id);

        // Act
        $deleted = $user->delete();

        // Assert
        expect($deleted)->toBeTrue();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    });

    it('changes nothing when the user is forgotten twice', function (): void {
        // Arrange
        $participant = User::factory()->create();
        $booking = createBookingOf($participant, ['scheduled_at' => now()->addWeek()], ['state' => BookingStatus::Active, 'total' => 5_000]);
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 5_000]);
        $this->assertDatabaseHas('events', ['id' => $booking->event_id, 'remaining' => 10]);
    });
});
