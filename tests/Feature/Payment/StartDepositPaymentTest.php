<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Payments\PaymentRequest;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\PaymentRecord;
use LucasLaurens\EventBooking\Domain\Exceptions\{NotBookingParticipant, PaymentNotStartable, PaymentProviderUnavailable};
use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, PaymentStatus};
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;
use LucasLaurens\EventBooking\Domain\DomainEvents\{PaymentFailed, PaymentStarted};
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedIdentityGenerator, InMemoryPaymentProvider, UnavailablePaymentProvider, WebhookFirstPaymentProvider};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{PaymentMustBeConfirmed, StartDepositPaymentAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Start a deposit payment', function (): void {
    beforeEach(function (): void {
        $this->paymentId = fake()->uuid();
        $this->handle = new PaymentHandle(['redirect_url' => fake()->url()]);
        $this->provider = new InMemoryPaymentProvider(fake()->word(), $this->handle);
        app()->instance(IdentityGenerator::class, new FixedIdentityGenerator($this->paymentId));
        app()->instance(PaymentProvider::class, $this->provider);
    });

    it('stores a pending payment of the deposit and hands the provider handle back to the participant', function (): void {
        // Arrange
        config(['event-booking.currency' => fake()->currencyCode()]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'deposit' => fake()->numberBetween(1_000, 2_000)]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        $response = app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($response->paymentId)->toBe($this->paymentId)
            ->and($response->handle)->toBe($this->handle);
        $this->assertDatabaseHas('payments', [
            'id' => $this->paymentId,
            'booking_id' => $booking->id,
            'amount' => $event->deposit,
            'currency' => config('event-booking.currency'),
            'state' => PaymentStatus::Pending->value,
            'provider' => $this->provider->name(),
            'provider_reference' => null,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => null,
        ]);
    });

    it('asks the provider only once the payment is committed, naming it by its id', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($this->provider->transactionLevelsAtStart)->toBe([$transactionLevelOutsideTheAction])
            ->and($this->provider->paymentRequests)->toEqual([new PaymentRequest(
                paymentId: $this->paymentId,
                amountCents: $event->deposit,
                currency: config('event-booking.currency'),
                bookingId: $booking->id,
                eventId: $event->id,
            )]);
    });

    it('refuses to start a payment', function (string $caller, array $eventAttributes, array $bookingAttributes, string $expectedException): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'pending_expiry_hours' => 24, ...$eventAttributes]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, ...$bookingAttributes]);
        $callerId = match ($caller) {
            'participant' => $booking->user_id,
            'owner' => $event->owner_id,
            'stranger' => $booking->user_id + $event->owner_id,
        };

        // Act & Assert
        expect(fn () => app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($callerId), $booking->id))
            ->toThrow($expectedException)
            ->and(PaymentRecord::query()->count())->toBe(0)
            ->and($this->provider->paymentRequests)->toBe([]);
    })->with([
        'the event owner is not the participant' => ['owner', [], [], NotBookingParticipant::class],
        'a stranger is not the participant' => ['stranger', [], [], NotBookingParticipant::class],
        'the booking is already active' => ['participant', [], ['state' => BookingStatus::Active], PaymentNotStartable::class],
        'the booking is cancelled' => ['participant', [], ['state' => BookingStatus::Cancelled], PaymentNotStartable::class],
        'the booking expired unpaid' => ['participant', [], ['created_at' => now()->subHours(25)], PaymentNotStartable::class],
        'the event asks no deposit' => ['participant', ['deposit' => 0], [], PaymentNotStartable::class],
    ]);

    it('marks the payment failed and tells the participant when the provider is unavailable', function (): void {
        // Arrange
        EventBus::fake([PaymentStarted::class, PaymentFailed::class]);
        $providerName = fake()->word();
        $errorMessage = fake()->sentence();
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider($providerName, $errorMessage));
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        $attempt = fn () => app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($attempt)->toThrow(PaymentProviderUnavailable::class);
        $this->assertDatabaseHas('payments', [
            'id' => $this->paymentId,
            'state' => PaymentStatus::Failed->value,
            'failure_reason' => PaymentFailureReason::ProviderError->value,
            'raw_message' => $errorMessage,
            'provider_reference' => null,
        ]);
        expect(PaymentRecord::query()->whereKey($this->paymentId)->value('settled_at'))->not->toBeNull();
        EventBus::assertNotDispatched(PaymentStarted::class);
        EventBus::assertDispatched(PaymentFailed::class, fn (PaymentFailed $failed): bool => $failed->paymentId === $this->paymentId
            && $failed->bookingId === $booking->id
            && $failed->eventId === $event->id
            && $failed->amountCents === $event->deposit
            && $failed->currency === config('event-booking.currency')
            && PaymentFailureReason::ProviderError === $failed->reason
            && $failed->rawMessage === $errorMessage
            && $failed->provider === $providerName
            && null === $failed->providerReference);
    });

    it('keeps a success the provider reported before its error', function (): void {
        // Arrange
        $reference = fake()->uuid();
        $confirmThenFail = function (PaymentRequest $request) use ($reference): never {
            app(PaymentMustBeConfirmed::class)->handle(new SystemActor(), $request->paymentId, $reference);

            throw new RuntimeException(fake()->sentence());
        };
        app()->instance(PaymentProvider::class, new WebhookFirstPaymentProvider(fake()->word(), $confirmThenFail));
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'price' => 25_000, 'deposit' => 5_000]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'total' => 0, 'remaining' => 25_000]);

        // Act
        $attempt = fn () => app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($attempt)->toThrow(PaymentProviderUnavailable::class);
        $this->assertDatabaseHas('payments', ['id' => $this->paymentId, 'state' => PaymentStatus::Succeeded->value, 'provider_reference' => $reference]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Active->value]);
    });

    it('announces the payment once the provider returned its handle', function (): void {
        // Arrange
        $announcements = [];
        EventBus::listen(function (PaymentStarted $started) use (&$announcements): void {
            $announcements[] = ['event' => $started, 'providerRequestsSoFar' => count($this->provider->paymentRequests)];
        });
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($announcements)->toEqual([[
            'event' => new PaymentStarted(
                paymentId: $this->paymentId,
                bookingId: $booking->id,
                eventId: $event->id,
                amountCents: $event->deposit,
                currency: config('event-booking.currency'),
            ),
            'providerRequestsSoFar' => 1,
        ]]);
    });
});
