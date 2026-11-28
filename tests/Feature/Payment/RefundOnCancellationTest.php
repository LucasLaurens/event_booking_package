<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, RefundRequest};
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundExceedsPayment;
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\ForgetUserAction;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingCancelled, RefundRequested};
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, RefundStatus};
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundFailureReason;
use LucasLaurens\EventBooking\Application\UseCases\Payment\{RefundMustBeConfirmed, RefundMustBeFailed, RefundMustBeRetried};
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedClock, FixedIdentityGenerator, InMemoryPaymentProvider, UnavailablePaymentProvider, WebhookFirstPaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};

/**
 * An active booking whose deposit payment succeeded, on an event starting at the given offset.
 *
 * @return array{BookingRecord, PaymentRecord}
 */
function createPaidBooking(string $startsIn, ?User $participant = null): array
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
    $booking = BookingRecord::factory()
        ->for($event, 'event')
        ->for($participant ?? User::factory()->create(), 'user')
        ->create(['state' => BookingStatus::Active, 'total' => 5_000, 'remaining' => 20_000]);
    $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => 5_000]);

    return [$booking, $payment];
}

describe('Refund on cancellation', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->startOfSecond()->toDateTimeString());
        $this->refundId = fake()->uuid();
        $this->provider = new InMemoryPaymentProvider(fake()->word(), new PaymentHandle());
        app()->instance(Clock::class, new FixedClock($this->now));
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($this->refundId));
        app()->instance(PaymentProvider::class, $this->provider);
    });

    it('stores the refund due of the succeeded payment and marks it requested once the provider accepted it', function (Closure $resolveCanceller): void {
        // Arrange
        [$booking, $payment] = createPaidBooking('+5 days');

        // Act
        app(CancelBookingAction::class)->handle($resolveCanceller($booking), $booking->id);

        // Assert
        $this->assertDatabaseHas('refunds', [
            'id' => $this->refundId,
            'payment_id' => $payment->id,
            'amount' => 5_000,
            'currency' => $payment->currency,
            'state' => RefundStatus::Pending->value,
            'provider' => $payment->provider,
            'provider_reference' => null,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => null,
            'cause' => RefundCause::BookingCancelled->value,
            'requested_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
    })->with([
        'cancelled by the participant' => [fn (BookingRecord $booking): UserActor => UserActor::ofUser($booking->user_id)],
        'cancelled by the owner' => [fn (BookingRecord $booking): UserActor => UserActor::ofUser($booking->event->owner_id)],
    ]);

    it('refunds a participant who is forgotten', function (): void {
        // Arrange
        $participant = User::factory()->create();
        [, $payment] = createPaidBooking('+5 days', $participant);

        // Act
        app(ForgetUserAction::class)->handle(new SystemActor(), $participant->id);

        // Assert
        $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'amount' => 5_000, 'cause' => RefundCause::BookingCancelled->value]);
    });

    it('stores no refund when nothing is due', function (): void {
        // Arrange
        [$booking] = createPaidBooking('+1 day');

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        $this->assertDatabaseCount('refunds', 0);
        expect($this->provider->refundRequests)->toBe([]);
    });

    it('asks the provider only once the cancellation is committed, naming the refund by its id', function (): void {
        // Arrange
        [$booking, $payment] = createPaidBooking('+5 days');
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($this->provider->refundRequests)->toEqual([new RefundRequest(
            refundId: $this->refundId,
            paymentReference: $payment->provider_reference,
            amountCents: 5_000,
            currency: $payment->currency,
        )])
            ->and($this->provider->transactionLevelsAtRefund)->toBe([$transactionLevelOutsideTheAction]);
    });

    it('keeps the cancellation and leaves the refund for the sweep when the provider is unavailable', function (): void {
        // Arrange
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider(fake()->word(), fake()->sentence()));
        [$booking] = createPaidBooking('+5 days');

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value]);
        $this->assertDatabaseHas('refunds', ['id' => $this->refundId, 'state' => RefundStatus::Pending->value, 'requested_at' => null]);
    });

    it('keeps the outcome the provider reported before it answered the request', function (Closure $settle, RefundStatus $outcome): void {
        // Arrange
        app()->instance(PaymentProvider::class, new WebhookFirstPaymentProvider(fake()->word(), $settle));
        [$booking] = createPaidBooking('+5 days');

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        $this->assertDatabaseHas('refunds', ['id' => $this->refundId, 'state' => $outcome->value]);
    })->with([
        'confirmed' => [
            fn (RefundRequest $request) => app(RefundMustBeConfirmed::class)->handle(new SystemActor(), $request->refundId, fake()->uuid()),
            RefundStatus::Succeeded,
        ],
        'failed' => [
            fn (RefundRequest $request) => app(RefundMustBeFailed::class)->handle(new SystemActor(), $request->refundId, RefundFailureReason::ProviderError, fake()->sentence()),
            RefundStatus::Failed,
        ],
    ]);

    it('lets the host retry a refund that failed before the provider answered the request', function (): void {
        // Arrange
        $failFirst = fn (RefundRequest $request) => app(RefundMustBeFailed::class)->handle(new SystemActor(), $request->refundId, RefundFailureReason::ProviderError, fake()->sentence());
        app()->instance(PaymentProvider::class, new WebhookFirstPaymentProvider(fake()->word(), $failFirst));
        [$booking] = createPaidBooking('+5 days');
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);
        $retryId = fake()->uuid();
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($retryId));
        app()->instance(PaymentProvider::class, $this->provider);

        // Act
        app(RefundMustBeRetried::class)->handle(new SystemActor(), $this->refundId);

        // Assert
        $this->assertDatabaseHas('refunds', ['id' => $this->refundId, 'state' => RefundStatus::Failed->value]);
        $this->assertDatabaseHas('refunds', ['id' => $retryId, 'state' => RefundStatus::Pending->value, 'requested_at' => $this->now->format('Y-m-d H:i:s')]);
    });

    it('refuses the cancellation rather than refund more than the payment', function (): void {
        // Arrange
        [$booking, $payment] = createPaidBooking('+5 days');
        RefundRecord::factory()->create(['payment_id' => $payment->id, 'amount' => 1, 'state' => RefundStatus::Pending]);

        // Act & Assert
        expect(fn () => app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id))
            ->toThrow(RefundExceedsPayment::class);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Active->value]);
        $this->assertDatabaseCount('refunds', 1);
        expect($this->provider->refundRequests)->toBe([]);
    });

    it('announces the cancellation, then the refund, once committed', function (): void {
        // Arrange
        [$booking, $payment] = createPaidBooking('+5 days');
        $announcements = [];
        EventBus::listen(function (BookingCancelled|RefundRequested $announced) use (&$announcements): void {
            $announcements[] = ['event' => $announced, 'transactionLevel' => DB::transactionLevel()];
        });
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($announcements)->toEqual([
            [
                'event' => new BookingCancelled(
                    bookingId: $booking->id,
                    eventId: $booking->event_id,
                    userId: $booking->user_id,
                    refundDueCents: 5_000,
                    reason: '',
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
            [
                'event' => new RefundRequested(
                    refundId: $this->refundId,
                    bookingId: $booking->id,
                    eventId: $booking->event_id,
                    amountCents: 5_000,
                    currency: $payment->currency,
                    cause: RefundCause::BookingCancelled,
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
        ]);
    });
});
