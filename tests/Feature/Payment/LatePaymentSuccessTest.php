<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, RefundRequest};
use LucasLaurens\EventBooking\Domain\DomainEvents\{PaymentSucceeded, RefundRequested};
use LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmPaymentAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, PaymentStatus, RefundStatus};
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedClock, FixedIdentityGenerator, InMemoryPaymentProvider, UnavailablePaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord};

describe('Late payment success', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->startOfSecond()->toDateTimeString());
        $this->refundId = fake()->uuid();
        $this->reference = fake()->uuid();
        $this->provider = new InMemoryPaymentProvider(fake()->word(), new PaymentHandle());
        app()->instance(Clock::class, new FixedClock($this->now));
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($this->refundId));
        app()->instance(PaymentProvider::class, $this->provider);
    });

    it('records the success and refunds it in full when the booking no longer waits for money', function (BookingStatus $state): void {
        // Arrange
        $booking = BookingRecord::factory()->create(['state' => $state, 'total' => 5_000, 'remaining' => 20_000]);
        $payment = PaymentRecord::factory()->create(['booking_id' => $booking->id, 'amount' => fake()->numberBetween(1_000, 5_000)]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'state' => PaymentStatus::Succeeded->value, 'provider_reference' => $this->reference]);
        $this->assertDatabaseHas('refunds', [
            'id' => $this->refundId,
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'state' => RefundStatus::Pending->value,
            'cause' => RefundCause::PaymentNotNeeded->value,
            'requested_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => $state->value, 'total' => 5_000, 'remaining' => 20_000]);
        expect($this->provider->refundRequests)->toEqual([new RefundRequest(
            refundId: $this->refundId,
            paymentReference: $this->reference,
            amountCents: $payment->amount,
            currency: $payment->currency,
        )]);
    })->with([
        'already active' => [BookingStatus::Active],
        'cancelled' => [BookingStatus::Cancelled],
    ]);

    it('refunds nothing when the success is reported again', function (BookingStatus $state): void {
        // Arrange
        $booking = BookingRecord::factory()->create(['state' => $state]);
        $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'provider_reference' => $this->reference]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseCount('refunds', 0);
        expect($this->provider->refundRequests)->toBe([]);
    })->with([
        'booking it activated' => [BookingStatus::Active],
        'booking cancelled since' => [BookingStatus::Cancelled],
    ]);

    it('keeps the success and leaves the refund for the sweep when the provider is unavailable', function (): void {
        // Arrange
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider(fake()->word(), fake()->sentence()));
        $booking = BookingRecord::factory()->create(['state' => BookingStatus::Cancelled]);
        $payment = PaymentRecord::factory()->create(['booking_id' => $booking->id]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'state' => PaymentStatus::Succeeded->value]);
        $this->assertDatabaseHas('refunds', ['id' => $this->refundId, 'state' => RefundStatus::Pending->value, 'requested_at' => null]);
    });

    it('announces the success, then the refund, once committed', function (): void {
        // Arrange
        $booking = BookingRecord::factory()->create(['state' => BookingStatus::Active]);
        $payment = PaymentRecord::factory()->create(['booking_id' => $booking->id]);
        $announcements = [];
        EventBus::listen(function (PaymentSucceeded|RefundRequested $announced) use (&$announcements): void {
            $announcements[] = ['event' => $announced, 'transactionLevel' => DB::transactionLevel()];
        });
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        expect($announcements)->toEqual([
            [
                'event' => new PaymentSucceeded(
                    paymentId: $payment->id,
                    bookingId: $booking->id,
                    eventId: $booking->event_id,
                    amountCents: $payment->amount,
                    currency: $payment->currency,
                    provider: $payment->provider,
                    providerReference: $this->reference,
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
            [
                'event' => new RefundRequested(
                    refundId: $this->refundId,
                    bookingId: $booking->id,
                    eventId: $booking->event_id,
                    amountCents: $payment->amount,
                    currency: $payment->currency,
                    cause: RefundCause::PaymentNotNeeded,
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
        ]);
    });
});
