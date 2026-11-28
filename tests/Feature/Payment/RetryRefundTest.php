<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Domain\DomainEvents\RefundRequested;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, RefundRequest};
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use LucasLaurens\EventBooking\Domain\ValueObjects\{RefundCause, RefundFailureReason};
use LucasLaurens\EventBooking\Application\UseCases\Payment\RetryRefundAction;
use LucasLaurens\EventBooking\Domain\Exceptions\{RefundExceedsPayment, RefundNotFound, RefundNotRetryable};
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedClock, FixedIdentityGenerator, InMemoryPaymentProvider, UnavailablePaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord, RefundRecord};

describe('Retry a refund', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->startOfSecond()->toDateTimeString());
        $this->retryId = fake()->uuid();
        $this->provider = new InMemoryPaymentProvider(fake()->word(), new PaymentHandle());
        app()->instance(Clock::class, new FixedClock($this->now));
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($this->retryId));
        app()->instance(PaymentProvider::class, $this->provider);
        $this->payment = PaymentRecord::factory()->succeeded()->create(['amount' => 5_000]);
        $this->failed = RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'amount' => 3_000,
            'currency' => $this->payment->currency,
            'provider' => $this->payment->provider,
            'state' => RefundStatus::Failed,
            'failure_reason' => RefundFailureReason::DestinationUnavailable->value,
            'raw_message' => fake()->sentence(),
            'settled_at' => now()->subHour(),
            'requested_at' => now()->subDay(),
        ]);
    });

    it('stores a new refund of the same amount under a new id and keeps the failed one in the history', function (): void {
        // Act
        $retryId = app(RetryRefundAction::class)->handle(new SystemActor(), $this->failed->id);

        // Assert
        expect($retryId)->toBe($this->retryId);
        $this->assertDatabaseHas('refunds', [
            'id' => $this->retryId,
            'payment_id' => $this->payment->id,
            'amount' => 3_000,
            'currency' => $this->failed->currency,
            'state' => RefundStatus::Pending->value,
            'provider' => $this->failed->provider,
            'provider_reference' => null,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => null,
            'cause' => RefundCause::Retry->value,
            'requested_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('refunds', ['id' => $this->failed->id, 'state' => RefundStatus::Failed->value]);
    });

    it('asks the provider only once the retry is committed, naming it by its new id', function (): void {
        // Arrange
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(RetryRefundAction::class)->handle(new SystemActor(), $this->failed->id);

        // Assert
        expect($this->provider->refundRequests)->toEqual([new RefundRequest(
            refundId: $this->retryId,
            paymentReference: $this->payment->provider_reference,
            amountCents: 3_000,
            currency: $this->failed->currency,
        )])
            ->and($this->provider->transactionLevelsAtRefund)->toBe([$transactionLevelOutsideTheAction]);
    });

    it('leaves the retry for the sweep when the provider is unavailable', function (): void {
        // Arrange
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider(fake()->word(), fake()->sentence()));

        // Act
        app(RetryRefundAction::class)->handle(new SystemActor(), $this->failed->id);

        // Assert
        $this->assertDatabaseHas('refunds', ['id' => $this->retryId, 'state' => RefundStatus::Pending->value, 'requested_at' => null]);
    });

    it('refuses to retry a refund that has not failed', function (RefundStatus $state): void {
        // Arrange
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'amount' => 1_000, 'state' => $state]);

        // Act & Assert
        expect(fn () => app(RetryRefundAction::class)->handle(new SystemActor(), $refund->id))
            ->toThrow(RefundNotRetryable::class);
        $this->assertDatabaseMissing('refunds', ['id' => $this->retryId]);
        expect($this->provider->refundRequests)->toBe([]);
    })->with([
        'still pending' => [RefundStatus::Pending],
        'succeeded' => [RefundStatus::Succeeded],
    ]);

    it('refuses the retry rather than refund more than the payment', function (): void {
        // Arrange
        RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'amount' => 2_001, 'state' => RefundStatus::Succeeded]);

        // Act & Assert
        expect(fn () => app(RetryRefundAction::class)->handle(new SystemActor(), $this->failed->id))
            ->toThrow(RefundExceedsPayment::class);
        $this->assertDatabaseMissing('refunds', ['id' => $this->retryId]);
        expect($this->provider->refundRequests)->toBe([]);
    });

    it('tells the host the refund is not one of the package', function (): void {
        // Act & Assert
        expect(fn () => app(RetryRefundAction::class)->handle(new SystemActor(), fake()->uuid()))
            ->toThrow(RefundNotFound::class);
    });

    it('announces the new refund once committed', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (RefundRequested $requested) use (&$announcements): void {
            $announcements[] = ['event' => $requested, 'transactionLevel' => DB::transactionLevel()];
        });
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(RetryRefundAction::class)->handle(new SystemActor(), $this->failed->id);

        // Assert
        expect($announcements)->toEqual([[
            'event' => new RefundRequested(
                refundId: $this->retryId,
                bookingId: $this->payment->booking_id,
                eventId: BookingRecord::query()->findOrFail($this->payment->booking_id)->event_id,
                amountCents: 3_000,
                currency: $this->failed->currency,
                cause: RefundCause::Retry,
            ),
            'transactionLevel' => $transactionLevelOutsideTheAction,
        ]]);
    });
});
