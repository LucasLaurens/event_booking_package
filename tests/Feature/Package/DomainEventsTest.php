<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookEventAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\CloseEventAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction;
use LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmPaymentAction;
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingActivated, BookingCancelled, BookingCreated, EventClosed, EventPublished};

describe('Public domain events', function (): void {
    it('announces a published event', function (): void {
        // Arrange
        EventBus::fake([EventPublished::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft]);

        // Act
        app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        EventBus::assertDispatched(EventPublished::class, fn (EventPublished $published): bool => $published->eventId === $event->id);
    });

    it('announces nothing when a transition is refused', function (): void {
        // Arrange
        EventBus::fake([EventPublished::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);

        // Act
        rescue(fn () => app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id), report: false);

        // Assert
        EventBus::assertNotDispatched(EventPublished::class);
    });

    it('announces a closed event', function (): void {
        // Arrange
        EventBus::fake([EventClosed::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);

        // Act
        app(CloseEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        EventBus::assertDispatched(EventClosed::class, fn (EventClosed $closed): bool => $closed->eventId === $event->id);
    });

    it('announces a created booking, without activating it', function (): void {
        // Arrange
        EventBus::fake([BookingCreated::class, BookingActivated::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addMonth()]);
        $participant = User::factory()->create();

        // Act
        $booking = app(BookEventAction::class)->handle(UserActor::ofUser($participant->id), $event->id);

        // Assert
        EventBus::assertDispatched(BookingCreated::class, fn (BookingCreated $created): bool => $created->bookingId === $booking->id && $created->eventId === $event->id && $created->userId === $participant->id);
        EventBus::assertNotDispatched(BookingActivated::class);
    });

    it('announces an activation once the host confirms the deposit payment', function (): void {
        // Arrange
        EventBus::fake([BookingActivated::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);
        $payment = PaymentRecord::factory()->create(['booking_id' => $booking->id, 'amount' => $event->deposit]);

        // Act
        app(ConfirmPaymentAction::class)->handle(new SystemActor(), $payment->id, fake()->uuid());

        // Assert
        EventBus::assertDispatched(BookingActivated::class, fn (BookingActivated $activated): bool => $activated->bookingId === $booking->id);
    });

    it('announces a cancelled booking', function (): void {
        // Arrange
        EventBus::fake([BookingCancelled::class]);
        $booking = BookingRecord::factory()->create(['state' => BookingStatus::Active]);
        PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => $booking->total]);

        // Act
        app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        EventBus::assertDispatched(BookingCancelled::class, fn (BookingCancelled $cancelled): bool => $cancelled->bookingId === $booking->id && $cancelled->eventId === $booking->event_id);
    });
});
