<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use LucasLaurens\EventBooking\Domain\ValueObjects\{PaymentFailureReason, RefundCause};
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedIdentityGenerator, InMemoryPaymentProvider};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, PaymentStatus, RefundStatus};
use LucasLaurens\EventBooking\Domain\DomainEvents\{DomainEvent, PaymentFailed, PaymentSucceeded, RefundRequested};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{AbandonStalePaymentsAction, ConfirmPaymentAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

/**
 * A payment still waiting for the provider, on a booking in the given status.
 */
function createPendingPaymentOfBooking(BookingStatus $bookingStatus, ?string $providerReference = null): PaymentRecord
{
    $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
    $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => $bookingStatus]);

    return PaymentRecord::factory()->create(['booking_id' => $booking->id, 'provider_reference' => $providerReference]);
}

describe('Abandon stale payments', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        app()->instance(Clock::class, new FixedClock($this->now));
    });

    it('marks failed, as abandoned, a pending payment whose booking no longer waits for it', function (BookingStatus $bookingStatus, ?string $reference): void {
        // Arrange
        $payment = createPendingPaymentOfBooking($bookingStatus, $reference);

        // Act
        $abandonedCount = app(AbandonStalePaymentsAction::class)->handle(new SystemActor());

        // Assert
        expect($abandonedCount)->toBe(1);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Failed->value,
            'failure_reason' => PaymentFailureReason::Abandoned->value,
            'raw_message' => '',
            'provider_reference' => $reference,
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
    })->with([
        'the booking expired or was cancelled' => [BookingStatus::Cancelled],
        'another payment activated the booking' => [BookingStatus::Active],
        'the event took place' => [BookingStatus::Done],
    ])->with([
        'the provider assigned no reference' => [null],
        'the provider assigned a reference' => [fn (): string => fake()->uuid()],
    ]);

    it('leaves alone a payment the booking still waits for, and a payment already settled', function (): void {
        // Arrange
        $awaited = createPendingPaymentOfBooking(BookingStatus::Pending);
        $cancelled = BookingRecord::factory()->create(['state' => BookingStatus::Cancelled]);
        $succeeded = PaymentRecord::factory()->succeeded()->create(['booking_id' => $cancelled->id]);
        $failed = PaymentRecord::factory()->create([
            'booking_id' => $cancelled->id,
            'state' => PaymentStatus::Failed,
            'failure_reason' => PaymentFailureReason::Declined,
            'settled_at' => now(),
        ]);

        // Act
        $abandonedCount = app(AbandonStalePaymentsAction::class)->handle(new SystemActor());

        // Assert
        expect($abandonedCount)->toBe(0);
        $this->assertDatabaseHas('payments', ['id' => $awaited->id, 'state' => PaymentStatus::Pending->value, 'failure_reason' => '']);
        $this->assertDatabaseHas('payments', ['id' => $succeeded->id, 'state' => PaymentStatus::Succeeded->value, 'failure_reason' => '']);
        $this->assertDatabaseHas('payments', ['id' => $failed->id, 'failure_reason' => PaymentFailureReason::Declined->value]);
    });

    it('announces each abandoned payment once committed, and nothing when run again', function (): void {
        // Arrange
        $payment = createPendingPaymentOfBooking(BookingStatus::Cancelled);
        $announcements = [];
        EventBus::listen(function (PaymentFailed $failed) use (&$announcements): void {
            $announcements[] = ['event' => $failed, 'transactionLevel' => DB::transactionLevel()];
        });
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(AbandonStalePaymentsAction::class)->handle(new SystemActor());
        $secondRunCount = app(AbandonStalePaymentsAction::class)->handle(new SystemActor());

        // Assert
        expect($secondRunCount)->toBe(0)
            ->and($announcements)->toEqual([[
                'event' => new PaymentFailed(
                    paymentId: $payment->id,
                    bookingId: $payment->booking_id,
                    eventId: BookingRecord::query()->findOrFail($payment->booking_id)->event_id,
                    amountCents: $payment->amount,
                    currency: $payment->currency,
                    reason: PaymentFailureReason::Abandoned,
                    rawMessage: '',
                    provider: $payment->provider,
                    providerReference: null,
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ]]);
    });

    it('still takes a success the provider reports later, and refunds it in full', function (): void {
        // Arrange
        $refundId = fake()->uuid();
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($refundId));
        app()->instance(PaymentProvider::class, new InMemoryPaymentProvider(fake()->word(), new PaymentHandle()));
        $payment = createPendingPaymentOfBooking(BookingStatus::Cancelled);
        $this->artisan('event-booking:sweep')->assertExitCode(0);
        $reference = fake()->uuid();
        $announcements = [];
        EventBus::listen(function (DomainEvent $announced) use (&$announcements): void {
            $announcements[] = $announced;
        });

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $reference);

        // Assert
        $eventId = BookingRecord::query()->findOrFail($payment->booking_id)->event_id;
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Succeeded->value,
            'failure_reason' => '',
            'provider_reference' => $reference,
        ]);
        $this->assertDatabaseHas('refunds', [
            'id' => $refundId,
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'cause' => RefundCause::PaymentNotNeeded->value,
            'state' => RefundStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $payment->booking_id, 'state' => BookingStatus::Cancelled->value]);
        expect($announcements)->toEqual([
            new PaymentSucceeded(
                paymentId: $payment->id,
                bookingId: $payment->booking_id,
                eventId: $eventId,
                amountCents: $payment->amount,
                currency: $payment->currency,
                provider: $payment->provider,
                providerReference: $reference,
            ),
            new RefundRequested(
                refundId: $refundId,
                bookingId: $payment->booking_id,
                eventId: $eventId,
                amountCents: $payment->amount,
                currency: $payment->currency,
                cause: RefundCause::PaymentNotNeeded,
            ),
        ]);
    });
});
