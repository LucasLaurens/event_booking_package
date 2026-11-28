<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Entities\{Payment, Refund};
use LucasLaurens\EventBooking\Domain\DomainEvents\RefundRequested;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundExceedsPayment;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Money, RefundCause};
use LucasLaurens\EventBooking\Domain\Statuses\{PaymentStatus, RefundStatus};

function buildPayment(PaymentStatus $status = PaymentStatus::Succeeded, int $amount = 5_000): Payment
{
    return new Payment(
        id: fake()->uuid(),
        bookingId: fake()->numberBetween(1, 1_000),
        eventId: fake()->numberBetween(1, 1_000),
        amount: Money::ofCents($amount),
        currency: fake()->currencyCode(),
        provider: fake()->word(),
        status: $status,
        providerReference: PaymentStatus::Succeeded === $status ? fake()->uuid() : null,
        failureReason: null,
        rawMessage: '',
        settledAt: PaymentStatus::Pending === $status ? null : new DateTimeImmutable(),
    );
}

function buildRefundOf(Payment $payment, int $amount, RefundStatus $status): Refund
{
    return new Refund(
        id: fake()->uuid(),
        paymentId: $payment->id,
        paymentReference: (string) $payment->getProviderReference(),
        bookingId: $payment->bookingId,
        eventId: $payment->eventId,
        amount: Money::ofCents($amount),
        currency: $payment->currency,
        provider: $payment->provider,
        cause: RefundCause::BookingCancelled,
        status: $status,
        requestedAt: null,
        providerReference: null,
        failureReason: null,
        rawMessage: '',
        settledAt: null,
    );
}

describe('Refund', function (): void {
    it('refunds a succeeded payment through a pending refund the provider has not been asked for yet', function (): void {
        // Arrange
        $payment = buildPayment(amount: 5_000);
        $refundId = fake()->uuid();

        // Act
        $refund = $payment->refund($refundId, Money::ofCents(3_000), RefundCause::BookingCancelled, []);

        // Assert
        expect($refund->id)->toBe($refundId)
            ->and($refund->paymentId)->toBe($payment->id)
            ->and($refund->paymentReference)->toBe($payment->getProviderReference())
            ->and($refund->amount->cents)->toBe(3_000)
            ->and($refund->currency)->toBe($payment->currency)
            ->and($refund->provider)->toBe($payment->provider)
            ->and($refund->cause)->toBe(RefundCause::BookingCancelled)
            ->and($refund->getStatus())->toBe(RefundStatus::Pending)
            ->and($refund->getRequestedAt())->toBeNull()
            ->and($refund->releaseEvents())->toEqual([new RefundRequested(
                refundId: $refundId,
                bookingId: $payment->bookingId,
                eventId: $payment->eventId,
                amountCents: 3_000,
                currency: $payment->currency,
                cause: RefundCause::BookingCancelled,
            )]);
    });

    it('never lets pending and succeeded refunds exceed the payment', function (RefundStatus $earlierStatus): void {
        // Arrange
        $payment = buildPayment(amount: 5_000);
        $earlier = buildRefundOf($payment, 3_000, $earlierStatus);

        // Act & Assert
        expect(fn (): Refund => $payment->refund(fake()->uuid(), Money::ofCents(2_001), RefundCause::BookingCancelled, [$earlier]))
            ->toThrow(RefundExceedsPayment::class);
    })->with([
        'pending refund' => [RefundStatus::Pending],
        'succeeded refund' => [RefundStatus::Succeeded],
    ]);

    it('refunds up to the whole payment', function (): void {
        // Arrange
        $payment = buildPayment(amount: 5_000);
        $earlier = buildRefundOf($payment, 3_000, RefundStatus::Succeeded);

        // Act
        $refund = $payment->refund(fake()->uuid(), Money::ofCents(2_000), RefundCause::BookingCancelled, [$earlier]);

        // Assert
        expect($refund->amount->cents)->toBe(2_000);
    });

    it('leaves failed refunds out of what was already refunded', function (): void {
        // Arrange
        $payment = buildPayment(amount: 5_000);
        $failed = buildRefundOf($payment, 5_000, RefundStatus::Failed);

        // Act
        $refund = $payment->refund(fake()->uuid(), Money::ofCents(5_000), RefundCause::Retry, [$failed]);

        // Assert
        expect($refund->amount->cents)->toBe(5_000);
    });

    it('refunds nothing of a payment that brought no money', function (PaymentStatus $status): void {
        // Arrange
        $payment = buildPayment($status);

        // Act & Assert
        expect(fn (): Refund => $payment->refund(fake()->uuid(), Money::ofCents(1), RefundCause::BookingCancelled, []))
            ->toThrow(RefundExceedsPayment::class);
    })->with([
        'pending' => [PaymentStatus::Pending],
        'failed' => [PaymentStatus::Failed],
    ]);

    it('remembers when the provider accepted the request', function (): void {
        // Arrange
        $refund = buildPayment()->refund(fake()->uuid(), Money::ofCents(1_000), RefundCause::BookingCancelled, []);
        $now = new DateTimeImmutable();

        // Act
        $refund->markRequested($now);

        // Assert
        expect($refund->getRequestedAt())->toBe($now)
            ->and($refund->getStatus())->toBe(RefundStatus::Pending);
    });
});
