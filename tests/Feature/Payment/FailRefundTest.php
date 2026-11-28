<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Domain\DomainEvents\RefundFailed;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundNotFound;
use LucasLaurens\EventBooking\Domain\ValueObjects\{RefundCause, RefundFailureReason};
use LucasLaurens\EventBooking\Application\UseCases\Payment\FailRefundAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord, RefundRecord};

describe('Fail a refund', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        app()->instance(Clock::class, new FixedClock($this->now));
        $this->payment = PaymentRecord::factory()->succeeded()->create();
        $this->reason = fake()->randomElement(RefundFailureReason::cases());
        $this->rawMessage = fake()->sentence();
    });

    it('marks a pending refund failed with its reason and raw message', function (?string $reference): void {
        // Arrange
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id]);

        // Act
        app(FailRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reason, $this->rawMessage, $reference);

        // Assert
        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'state' => RefundStatus::Failed->value,
            'failure_reason' => $this->reason->value,
            'raw_message' => $this->rawMessage,
            'provider_reference' => $reference,
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
    })->with([
        'the provider assigned no reference' => [null],
        'the provider assigned a reference' => [fn (): string => fake()->uuid()],
    ]);

    it('ignores a failure reported once the outcome is known', function (RefundStatus $state): void {
        // Arrange
        EventBus::fake([RefundFailed::class]);
        $reference = fake()->uuid();
        $refund = RefundRecord::factory()->create([
            'payment_id' => $this->payment->id,
            'state' => $state,
            'provider_reference' => $reference,
            'failure_reason' => '',
            'raw_message' => '',
        ]);

        // Act
        app(FailRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reason, $this->rawMessage, fake()->uuid());

        // Assert
        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'state' => $state->value,
            'provider_reference' => $reference,
            'failure_reason' => '',
            'raw_message' => '',
        ]);
        EventBus::assertNotDispatched(RefundFailed::class);
    })->with([
        'the refund succeeded' => [RefundStatus::Succeeded],
        'the failure was already reported' => [RefundStatus::Failed],
    ]);

    it('tells the host the refund is not one of the package', function (): void {
        // Act & Assert
        expect(fn () => app(FailRefundAction::class)->handle(new SystemActor(), fake()->uuid(), $this->reason, $this->rawMessage))
            ->toThrow(RefundNotFound::class);
    });

    it('announces the failure once committed', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (RefundFailed $failed) use (&$announcements): void {
            $announcements[] = ['event' => $failed, 'transactionLevel' => DB::transactionLevel()];
        });
        $reference = fake()->uuid();
        $refund = RefundRecord::factory()->create(['payment_id' => $this->payment->id]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(FailRefundAction::class)->handle(new SystemActor(), $refund->id, $this->reason, $this->rawMessage, $reference);

        // Assert
        expect($announcements)->toEqual([[
            'event' => new RefundFailed(
                refundId: $refund->id,
                bookingId: $this->payment->booking_id,
                eventId: BookingRecord::query()->findOrFail($this->payment->booking_id)->event_id,
                amountCents: $refund->amount,
                currency: $refund->currency,
                cause: RefundCause::BookingCancelled,
                reason: $this->reason,
                rawMessage: $this->rawMessage,
                provider: $refund->provider,
                providerReference: $reference,
            ),
            'transactionLevel' => $transactionLevelOutsideTheAction,
        ]]);
    });
});
