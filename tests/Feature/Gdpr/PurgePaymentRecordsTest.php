<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\{PaymentFailureReason, RefundCause};
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\PurgePaymentRecordsAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord, RefundRecord};

describe('Purge payment records', function (): void {
    beforeEach(function (): void {
        $this->settledBefore = now()->subYears(10)->toDateTimeImmutable();
        $this->longAgo = now()->subYears(11);
        $this->doneBooking = BookingRecord::factory()->create(['state' => BookingStatus::Done]);
    });

    it('deletes a payment with its refunds once all of them are settled before the date, for every user', function (): void {
        // Arrange
        $forgottenBooking = BookingRecord::factory()->create(['user_id' => null, 'state' => BookingStatus::Cancelled]);
        $refunded = PaymentRecord::factory()->succeeded()->create(['booking_id' => $forgottenBooking->id, 'settled_at' => $this->longAgo]);
        RefundRecord::factory()->failed()->create(['payment_id' => $refunded->id, 'settled_at' => $this->longAgo]);
        RefundRecord::factory()->succeeded()->create(['payment_id' => $refunded->id, 'settled_at' => $this->longAgo]);
        $failed = PaymentRecord::factory()->failed()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->longAgo]);
        EventBus::fake();

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), $this->settledBefore);

        // Assert
        expect($deleted)->toBe(4);
        $this->assertDatabaseMissing('payments', ['id' => $refunded->id]);
        $this->assertDatabaseMissing('payments', ['id' => $failed->id]);
        $this->assertDatabaseEmpty('refunds');
        $this->assertDatabaseHas('bookings', ['id' => $forgottenBooking->id]);
        EventBus::assertNothingDispatched();
    });

    it('deletes a late success with the refund that handed it back, and an abandoned payment', function (): void {
        // Arrange
        $lateSuccess = PaymentRecord::factory()->succeeded()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->longAgo]);
        PaymentRecord::factory()->failed()->create(['booking_id' => $this->doneBooking->id, 'failure_reason' => PaymentFailureReason::Abandoned->value, 'raw_message' => '', 'settled_at' => $this->longAgo]);
        RefundRecord::factory()->succeeded()->create(['payment_id' => $lateSuccess->id, 'cause' => RefundCause::PaymentNotNeeded, 'settled_at' => $this->longAgo]);

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), $this->settledBefore);

        // Assert
        expect($deleted)->toBe(3);
        $this->assertDatabaseEmpty('payments');
        $this->assertDatabaseEmpty('refunds');
    });

    it('keeps a payment that still has a pending refund', function (): void {
        // Arrange
        $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->longAgo]);
        $settled = RefundRecord::factory()->succeeded()->create(['payment_id' => $payment->id, 'settled_at' => $this->longAgo]);
        $pending = RefundRecord::factory()->create(['payment_id' => $payment->id]);

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), $this->settledBefore);

        // Assert
        expect($deleted)->toBe(0);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('refunds', ['id' => $settled->id]);
        $this->assertDatabaseHas('refunds', ['id' => $pending->id]);
    });

    it('keeps a payment settled on or after the date, or whose refund was', function (): void {
        // Arrange
        $pending = PaymentRecord::factory()->create(['booking_id' => $this->doneBooking->id]);
        $onTheDate = PaymentRecord::factory()->succeeded()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->settledBefore]);
        $recent = PaymentRecord::factory()->failed()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => now()]);
        $refundedLater = PaymentRecord::factory()->succeeded()->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->longAgo]);
        RefundRecord::factory()->succeeded()->create(['payment_id' => $refundedLater->id, 'settled_at' => $this->settledBefore]);

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), $this->settledBefore);

        // Assert
        expect($deleted)->toBe(0)
            ->and(PaymentRecord::query()->pluck('id')->all())->toEqualCanonicalizing([$pending->id, $onTheDate->id, $recent->id, $refundedLater->id]);
        $this->assertDatabaseCount('refunds', 1);
    });

    it('keeps the payments of a booking still open, even when the date is later than they settled', function (BookingStatus $open): void {
        // Arrange
        $booking = BookingRecord::factory()->create(['state' => $open]);
        $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'settled_at' => $this->longAgo]);

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), now()->addDay()->toDateTimeImmutable());

        // Assert
        expect($deleted)->toBe(0);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    })->with([
        'pending' => [BookingStatus::Pending],
        'active' => [BookingStatus::Active],
    ]);

    it('purges more payments than one batch holds', function (): void {
        // Arrange
        PaymentRecord::factory()->failed()->count(PurgePaymentRecordsAction::BATCH_SIZE + 1)->create(['booking_id' => $this->doneBooking->id, 'settled_at' => $this->longAgo]);

        // Act
        $deleted = app(PurgePaymentRecordsAction::class)->handle(new SystemActor(), $this->settledBefore);

        // Assert
        expect($deleted)->toBe(PurgePaymentRecordsAction::BATCH_SIZE + 1);
        $this->assertDatabaseEmpty('payments');
    });
});
