<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, RefundRequest};
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\UseCases\Payment\RequestUnsentRefundsAction;
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedClock, InMemoryPaymentProvider, UnavailablePaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{PaymentRecord, RefundRecord};

describe('Request unsent refunds', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        $this->provider = new InMemoryPaymentProvider(fake()->word(), new PaymentHandle());
        app()->instance(Clock::class, new FixedClock($this->now));
        app()->instance(PaymentProvider::class, $this->provider);
        $this->payment = PaymentRecord::factory()->succeeded()->create(['amount' => 5_000]);
    });

    it('asks the provider again, under the same id, for every pending refund it has not accepted yet', function (): void {
        // Arrange
        $unsent = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'amount' => 2_000, 'state' => RefundStatus::Pending, 'requested_at' => null]);

        // Act
        $requestedCount = app(RequestUnsentRefundsAction::class)->handle(new SystemActor());

        // Assert
        expect($requestedCount)->toBe(1)
            ->and($this->provider->refundRequests)->toEqual([new RefundRequest(
                refundId: $unsent->id,
                paymentReference: $this->payment->provider_reference,
                amountCents: 2_000,
                currency: $unsent->currency,
            )]);
        $this->assertDatabaseHas('refunds', [
            'id' => $unsent->id,
            'state' => RefundStatus::Pending->value,
            'requested_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
    });

    it('leaves alone a refund already requested or settled', function (RefundStatus $state, bool $requested): void {
        // Arrange
        RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'state' => $state,
            'requested_at' => $requested ? now() : null,
        ]);

        // Act
        $requestedCount = app(RequestUnsentRefundsAction::class)->handle(new SystemActor());

        // Assert
        expect($requestedCount)->toBe(0)
            ->and($this->provider->refundRequests)->toBe([]);
    })->with([
        'requested, waiting for the provider' => [RefundStatus::Pending, true],
        'settled before it was marked requested' => [RefundStatus::Succeeded, false],
        'failed before it was marked requested' => [RefundStatus::Failed, false],
    ]);

    it('asks for one batch of the oldest unsent refunds per run, and leaves the rest to the next', function (): void {
        // Arrange
        $ids = RefundRecord::factory()->count(RequestUnsentRefundsAction::BATCH_SIZE + 1)
            ->create(['payment_id' => $this->payment->id, 'amount' => 1, 'state' => RefundStatus::Pending, 'requested_at' => null])
            ->pluck('id')
            ->sort()
            ->values();

        // Act
        $requestedCount = app(RequestUnsentRefundsAction::class)->handle(new SystemActor());

        // Assert
        expect($requestedCount)->toBe(RequestUnsentRefundsAction::BATCH_SIZE)
            ->and(array_map(fn (RefundRequest $request): string => $request->refundId, $this->provider->refundRequests))
            ->toBe($ids->take(RequestUnsentRefundsAction::BATCH_SIZE)->all());
        $this->assertDatabaseHas('refunds', ['id' => $ids->last(), 'requested_at' => null]);
    });

    it('keeps the refund unsent for the next run when the provider is unavailable', function (): void {
        // Arrange
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider(fake()->word(), fake()->sentence()));
        $unsent = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'state' => RefundStatus::Pending, 'requested_at' => null]);

        // Act
        $requestedCount = app(RequestUnsentRefundsAction::class)->handle(new SystemActor());

        // Assert
        expect($requestedCount)->toBe(0);
        $this->assertDatabaseHas('refunds', ['id' => $unsent->id, 'state' => RefundStatus::Pending->value, 'requested_at' => null]);
    });
});
