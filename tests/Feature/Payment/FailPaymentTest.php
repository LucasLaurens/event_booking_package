<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Domain\DomainEvents\PaymentFailed;
use LucasLaurens\EventBooking\Domain\Exceptions\PaymentNotFound;
use LucasLaurens\EventBooking\Domain\ValueObjects\{PaymentFailureReason, ProviderText};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, PaymentStatus};
use LucasLaurens\EventBooking\Application\UseCases\Payment\FailPaymentAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

describe('Fail a payment', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        app()->instance(Clock::class, new FixedClock($this->now));
        $this->event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $this->booking = BookingRecord::factory()->for($this->event, 'event')->create(['state' => BookingStatus::Pending]);
        $this->reason = fake()->randomElement(PaymentFailureReason::cases());
        $this->rawMessage = fake()->sentence();
    });

    it('marks a pending payment failed with its reason and raw message, leaving the booking pending', function (?string $reference): void {
        // Arrange
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id]);

        // Act
        app(FailPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reason, $this->rawMessage, $reference);

        // Assert
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Failed->value,
            'failure_reason' => $this->reason->value,
            'raw_message' => $this->rawMessage,
            'provider_reference' => $reference,
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'state' => BookingStatus::Pending->value]);
    })->with([
        'the provider assigned no reference' => [null],
        'the provider assigned a reference' => [fn (): string => fake()->uuid()],
    ]);

    it('ignores a failure reported once the outcome is known', function (PaymentStatus $state): void {
        // Arrange
        EventBus::fake([PaymentFailed::class]);
        $reference = fake()->uuid();
        $payment = PaymentRecord::factory()->create([
            'booking_id' => $this->booking->id,
            'state' => $state,
            'provider_reference' => $reference,
            'failure_reason' => '',
            'raw_message' => '',
        ]);

        // Act
        app(FailPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reason, $this->rawMessage, fake()->uuid());

        // Assert
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => $state->value,
            'provider_reference' => $reference,
            'failure_reason' => '',
            'raw_message' => '',
        ]);
        EventBus::assertNotDispatched(PaymentFailed::class);
    })->with([
        'the payment succeeded' => [PaymentStatus::Succeeded],
        'the failure was already reported' => [PaymentStatus::Failed],
    ]);

    it('tells the host the payment is not one of the package', function (): void {
        // Act & Assert
        expect(fn () => app(FailPaymentAction::class)->handle(new SystemActor(), fake()->uuid(), $this->reason, $this->rawMessage))
            ->toThrow(PaymentNotFound::class);
    });

    it('announces the failure once committed', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (PaymentFailed $failed) use (&$announcements): void {
            $announcements[] = ['event' => $failed, 'transactionLevel' => DB::transactionLevel()];
        });
        $reference = fake()->uuid();
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(FailPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reason, $this->rawMessage, $reference);

        // Assert
        expect($announcements)->toEqual([[
            'event' => new PaymentFailed(
                paymentId: $payment->id,
                bookingId: $this->booking->id,
                eventId: $this->event->id,
                amountCents: $payment->amount,
                currency: $payment->currency,
                reason: $this->reason,
                rawMessage: $this->rawMessage,
                provider: $payment->provider,
                providerReference: $reference,
            ),
            'transactionLevel' => $transactionLevelOutsideTheAction,
        ]]);
    });

    it('stores an oversize report cut to the columns, so a strict database accepts it', function (): void {
        // Arrange
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id]);
        $reference = buildOversizeReference();
        $rawMessage = buildOversizeRawMessage();

        // Act
        app(FailPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reason, $rawMessage, $reference);

        // Assert
        $stored = PaymentRecord::query()->findOrFail($payment->id);
        expect(strlen((string) $stored->provider_reference))->toBeLessThanOrEqual(ProviderText::REFERENCE_MAX_BYTES)
            ->and(strlen($stored->raw_message))->toBeLessThanOrEqual(ProviderText::RAW_MESSAGE_MAX_BYTES)
            ->and($stored->state)->toBe(PaymentStatus::Failed);
    });
});
