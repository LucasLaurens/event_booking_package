<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Domain\DomainEvents\RefundSucceeded;
use LucasLaurens\EventBooking\Domain\ValueObjects\{ProviderText, RefundCause, RefundFailureReason};
use LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmRefundAction;
use LucasLaurens\EventBooking\Domain\Exceptions\{ConflictingProviderReference, InvalidTransition, RefundNotFound};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord, RefundRecord};

describe('Confirm a refund', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        app()->instance(Clock::class, new FixedClock($this->now));
        $this->payment = PaymentRecord::factory()->succeeded()->create();
        $this->reference = fake()->uuid();
    });

    it('marks a pending refund succeeded under the reference the provider gave it', function (): void {
        // Arrange
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'requested_at' => now()]);

        // Act
        app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'state' => RefundStatus::Succeeded->value,
            'provider_reference' => $this->reference,
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
    });

    it('does nothing when the same reference is confirmed again', function (): void {
        // Arrange
        EventBus::fake([RefundSucceeded::class]);
        $settledAt = now()->subHour()->startOfSecond();
        $refund = RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'state' => RefundStatus::Succeeded,
            'provider_reference' => $this->reference,
            'settled_at' => $settledAt,
        ]);

        // Act
        app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'state' => RefundStatus::Succeeded->value,
            'settled_at' => $settledAt->toDateTimeString(),
        ]);
        EventBus::assertNothingDispatched();
    });

    it('refuses another reference than the one the provider already gave', function (RefundStatus $state): void {
        // Arrange
        EventBus::fake([RefundSucceeded::class]);
        $refund = RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'state' => $state,
            'provider_reference' => $this->reference,
        ]);

        // Act & Assert
        expect(fn () => app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, fake()->uuid()))
            ->toThrow(ConflictingProviderReference::class);
        $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'state' => $state->value, 'provider_reference' => $this->reference]);
        EventBus::assertNothingDispatched();
    })->with([
        'already succeeded' => [RefundStatus::Succeeded],
        'failed with a reference' => [RefundStatus::Failed],
    ]);

    it('refuses a success reported on a refund that already failed, since its retry may be under way', function (): void {
        // Arrange
        EventBus::fake([RefundSucceeded::class]);
        $refund = RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'state' => RefundStatus::Failed,
            'failure_reason' => RefundFailureReason::Declined->value,
        ]);

        // Act & Assert
        expect(fn () => app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reference))
            ->toThrow(InvalidTransition::class);
        $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'state' => RefundStatus::Failed->value, 'provider_reference' => null]);
        EventBus::assertNothingDispatched();
    });

    it('tells the host the refund is not one of the package', function (): void {
        // Act & Assert
        expect(fn () => app(ConfirmRefundAction::class)->handle(new SystemActor(), fake()->uuid(), $this->reference))
            ->toThrow(RefundNotFound::class);
    });

    it('announces the success once committed', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (RefundSucceeded $succeeded) use (&$announcements): void {
            $announcements[] = ['event' => $succeeded, 'transactionLevel' => DB::transactionLevel()];
        });
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'cause' => RefundCause::PaymentNotNeeded]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reference);

        // Assert
        expect($announcements)->toEqual([[
            'event' => new RefundSucceeded(
                refundId: $refund->id,
                bookingId: $this->payment->booking_id,
                eventId: BookingRecord::query()->findOrFail($this->payment->booking_id)->event_id,
                amountCents: $refund->amount,
                currency: $refund->currency,
                cause: RefundCause::PaymentNotNeeded,
                provider: $refund->provider,
                providerReference: $this->reference,
            ),
            'transactionLevel' => $transactionLevelOutsideTheAction,
        ]]);
    });

    it('stores an oversize reference cut to its column and takes the repeated webhook without a conflict', function (): void {
        // Arrange
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id, 'requested_at' => now()]);
        $reference = buildOversizeReference();
        app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $reference);

        // Act
        app(ConfirmRefundAction::class)->handle(new SystemActor(), $refund->id, $reference);

        // Assert
        $stored = RefundRecord::query()->findOrFail($refund->id);
        expect(strlen((string) $stored->provider_reference))->toBeLessThanOrEqual(ProviderText::REFERENCE_MAX_BYTES)
            ->and($stored->state)->toBe(RefundStatus::Succeeded);
    });
});
