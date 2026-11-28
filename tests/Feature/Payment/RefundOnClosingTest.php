<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\Clock;
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundExceedsPayment;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\CloseEventAction;
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingCancelled, EventClosed, RefundRequested};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, RefundStatus};
use LucasLaurens\EventBooking\Tests\Fixtures\{FixedClock, InMemoryPaymentProvider, PartlyUnavailablePaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};

/**
 * An active booking on the event whose deposit payment succeeded.
 */
function createPaidBookingOn(EventRecord $event, int $paidCents): PaymentRecord
{
    $booking = BookingRecord::factory()
        ->for($event, 'event')
        ->create(['state' => BookingStatus::Active, 'total' => $paidCents]);

    return PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => $paidCents]);
}

describe('Refunds when an event closes', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable(now()->startOfSecond()->toDateTimeString());
        $this->provider = new InMemoryPaymentProvider(fake()->word(), new PaymentHandle());
        app()->instance(Clock::class, new FixedClock($this->now));
        app()->instance(PaymentProvider::class, $this->provider);
        $this->event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addDay()]);
        $this->owner = UserActor::ofUser($this->event->owner_id);
    });

    it('stores a refund of every paid booking and requests each once the closing is committed', function (): void {
        // Arrange
        $payments = collect([fake()->numberBetween(1_000, 5_000), fake()->numberBetween(1_000, 5_000), fake()->numberBetween(1_000, 5_000)])
            ->map(fn (int $paidCents): PaymentRecord => createPaidBookingOn($this->event, $paidCents));
        BookingRecord::factory()->for($this->event, 'event')->create(['state' => BookingStatus::Pending, 'total' => 0]);
        $transactionLevelOutsideTheAction = DB::transactionLevel();

        // Act
        app(CloseEventAction::class)->handle($this->owner, $this->event->id);

        // Assert
        $this->assertDatabaseCount('refunds', 3);
        $payments->each(fn (PaymentRecord $payment) => $this->assertDatabaseHas('refunds', [
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'state' => RefundStatus::Pending->value,
            'cause' => RefundCause::BookingCancelled->value,
            'requested_at' => $this->now->format('Y-m-d H:i:s'),
        ]));
        expect(array_map(fn ($request): string => $request->paymentReference, $this->provider->refundRequests))
            ->toEqualCanonicalizing($payments->pluck('provider_reference')->all())
            ->and($this->provider->transactionLevelsAtRefund)->toBe(array_fill(0, 3, $transactionLevelOutsideTheAction));
    });

    it('closes nothing when one refund cannot be stored', function (): void {
        // Arrange
        $refundable = createPaidBookingOn($this->event, 5_000);
        $alreadyRefunded = createPaidBookingOn($this->event, 5_000);
        RefundRecord::factory()->create(['payment_id' => $alreadyRefunded->id, 'amount' => 1, 'state' => RefundStatus::Pending]);

        // Act & Assert
        expect(fn () => app(CloseEventAction::class)->handle($this->owner, $this->event->id))
            ->toThrow(RefundExceedsPayment::class);
        $this->assertDatabaseHas('events', ['id' => $this->event->id, 'state' => EventStatus::Published->value]);
        $this->assertDatabaseHas('bookings', ['id' => $refundable->booking_id, 'state' => BookingStatus::Active->value]);
        $this->assertDatabaseCount('refunds', 1);
        expect($this->provider->refundRequests)->toBe([]);
    });

    it('leaves a refund the provider refused for the sweep and requests the others', function (): void {
        // Arrange
        $refused = createPaidBookingOn($this->event, 5_000);
        $accepted = createPaidBookingOn($this->event, 5_000);
        $provider = new PartlyUnavailablePaymentProvider(fake()->word(), $refused->provider_reference);
        app()->instance(PaymentProvider::class, $provider);

        // Act
        app(CloseEventAction::class)->handle($this->owner, $this->event->id);

        // Assert
        $this->assertDatabaseHas('events', ['id' => $this->event->id, 'state' => EventStatus::Closed->value]);
        $this->assertDatabaseHas('refunds', ['payment_id' => $refused->id, 'requested_at' => null]);
        $this->assertDatabaseHas('refunds', ['payment_id' => $accepted->id, 'requested_at' => $this->now->format('Y-m-d H:i:s')]);
        expect(array_map(fn ($request): string => $request->paymentReference, $provider->refundRequests))
            ->toBe([$accepted->provider_reference]);
    });

    it('announces the closing and the cancellations, then every refund, once committed', function (): void {
        // Arrange
        createPaidBookingOn($this->event, 5_000);
        createPaidBookingOn($this->event, 5_000);
        $announcements = [];
        EventBus::listen(function (EventClosed|BookingCancelled|RefundRequested $announced) use (&$announcements): void {
            $announcements[] = [$announced::class, DB::transactionLevel()];
        });
        $outside = DB::transactionLevel();

        // Act
        app(CloseEventAction::class)->handle($this->owner, $this->event->id);

        // Assert
        expect($announcements)->toBe([
            [EventClosed::class, $outside],
            [BookingCancelled::class, $outside],
            [BookingCancelled::class, $outside],
            [RefundRequested::class, $outside],
            [RefundRequested::class, $outside],
        ]);
    });
});
