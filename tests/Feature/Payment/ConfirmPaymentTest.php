<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Domain\ValueObjects\{PaymentFailureReason, ProviderText};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, PaymentStatus};
use LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmPaymentAction;
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingActivated, PaymentSucceeded};
use LucasLaurens\EventBooking\Domain\Exceptions\{ConflictingProviderReference, PaymentNotFound};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

describe('Confirm a payment', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->addMinute()->startOfSecond()->toDateTimeString());
        app()->instance(Clock::class, new FixedClock($this->now));
        $this->event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $this->booking = BookingRecord::factory()->for($this->event, 'event')->create([
            'state' => BookingStatus::Pending,
            'total' => 0,
            'remaining' => $this->event->price,
        ]);
        $this->reference = fake()->uuid();
    });

    it('marks a pending payment succeeded and activates its pending booking', function (): void {
        // Arrange
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id, 'amount' => $this->event->deposit]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Succeeded->value,
            'provider_reference' => $this->reference,
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $this->booking->id,
            'state' => BookingStatus::Active->value,
            'total' => $this->event->deposit,
            'remaining' => $this->event->price - $this->event->deposit,
        ]);
    });

    it('accepts money that arrives after a reported failure', function (): void {
        // Arrange
        $payment = PaymentRecord::factory()->create([
            'booking_id' => $this->booking->id,
            'amount' => $this->event->deposit,
            'state' => PaymentStatus::Failed,
            'failure_reason' => PaymentFailureReason::Declined->value,
            'raw_message' => fake()->sentence(),
            'settled_at' => now()->subHour(),
        ]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Succeeded->value,
            'provider_reference' => $this->reference,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => $this->now->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'state' => BookingStatus::Active->value]);
    });

    it('does nothing when the same reference is confirmed again', function (): void {
        // Arrange
        EventBus::fake([PaymentSucceeded::class, BookingActivated::class]);
        $this->booking->forceFill(['state' => BookingStatus::Active])->save();
        $settledAt = now()->subHour()->startOfSecond();
        $payment = PaymentRecord::factory()->create([
            'booking_id' => $this->booking->id,
            'state' => PaymentStatus::Succeeded,
            'provider_reference' => $this->reference,
            'settled_at' => $settledAt,
        ]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'state' => PaymentStatus::Succeeded->value,
            'settled_at' => $settledAt->toDateTimeString(),
        ]);
        EventBus::assertNothingDispatched();
    });

    it('refuses another reference than the one the provider already gave', function (PaymentStatus $state): void {
        // Arrange
        EventBus::fake([PaymentSucceeded::class, BookingActivated::class]);
        $payment = PaymentRecord::factory()->create([
            'booking_id' => $this->booking->id,
            'state' => $state,
            'provider_reference' => $this->reference,
        ]);

        // Act & Assert
        expect(fn () => app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, fake()->uuid()))
            ->toThrow(ConflictingProviderReference::class);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'state' => $state->value, 'provider_reference' => $this->reference]);
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'state' => BookingStatus::Pending->value]);
        EventBus::assertNothingDispatched();
    })->with([
        'already succeeded' => [PaymentStatus::Succeeded],
        'failed with a reference' => [PaymentStatus::Failed],
    ]);

    it('records the money without touching a booking that no longer waits for it', function (BookingStatus $state): void {
        // Arrange
        EventBus::fake([BookingActivated::class]);
        $this->booking->forceFill(['state' => $state])->save();
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'state' => PaymentStatus::Succeeded->value]);
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'state' => $state->value, 'total' => 0]);
        EventBus::assertNotDispatched(BookingActivated::class);
    })->with([
        'already active' => [BookingStatus::Active],
        'cancelled' => [BookingStatus::Cancelled],
    ]);

    it('tells the host the payment is not one of the package', function (): void {
        // Act & Assert
        expect(fn () => app(ConfirmPaymentAction::class)->handle(new SystemActor(), fake()->uuid(), $this->reference))
            ->toThrow(PaymentNotFound::class);
    });

    it('announces the success, then the activation, once committed', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (PaymentSucceeded|BookingActivated $announced) use (&$announcements): void {
            $announcements[] = ['event' => $announced, 'transactionLevel' => DB::transactionLevel()];
        });
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id, 'amount' => $this->event->deposit]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $this->reference);

        // Assert
        expect($announcements)->toEqual([
            [
                'event' => new PaymentSucceeded(
                    paymentId: $payment->id,
                    bookingId: $this->booking->id,
                    eventId: $this->event->id,
                    amountCents: $this->event->deposit,
                    currency: $payment->currency,
                    provider: $payment->provider,
                    providerReference: $this->reference,
                ),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
            [
                'event' => new BookingActivated($this->booking->id, $this->event->id),
                'transactionLevel' => $transactionLevelOutsideTheAction,
            ],
        ]);
    });

    it('stores an oversize reference cut to its column and takes the repeated webhook without a conflict', function (): void {
        // Arrange
        $payment = PaymentRecord::factory()->create(['booking_id' => $this->booking->id, 'amount' => $this->event->deposit]);
        $reference = buildOversizeReference();
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $reference);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, $reference);

        // Assert
        $stored = PaymentRecord::query()->findOrFail($payment->id);
        expect(strlen((string) $stored->provider_reference))->toBeLessThanOrEqual(ProviderText::REFERENCE_MAX_BYTES)
            ->and($stored->state)->toBe(PaymentStatus::Succeeded);
    });
});
