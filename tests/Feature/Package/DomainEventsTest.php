<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\{Booking, Event};
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Event\{CloseAction, PublishAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{CancelAction, RecordDepositPaymentAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\{DoneAction, StoreAction};
use LucasLaurens\EventBooking\Domain\Events\{BookingActivated, BookingCancelled, BookingCreated, BookingDone, EventClosed, EventPublished};

describe('Public domain events', function (): void {
    it('announces a published event', function (): void {
        // Arrange
        EventBus::fake([EventPublished::class]);
        $event = Event::factory()->create(['state' => EventStatus::Draft]);

        // Act
        app(PublishAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        EventBus::assertDispatched(EventPublished::class, fn (EventPublished $published): bool => $published->eventId === $event->id);
    });

    it('announces nothing when a transition is refused', function (): void {
        // Arrange
        EventBus::fake([EventPublished::class]);
        $event = Event::factory()->create(['state' => EventStatus::Published]);

        // Act
        rescue(fn () => app(PublishAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id), report: false);

        // Assert
        EventBus::assertNotDispatched(EventPublished::class);
    });

    it('announces a closed event', function (): void {
        // Arrange
        EventBus::fake([EventClosed::class]);
        $event = Event::factory()->create(['state' => EventStatus::Published]);

        // Act
        app(CloseAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        EventBus::assertDispatched(EventClosed::class, fn (EventClosed $closed): bool => $closed->eventId === $event->id);
    });

    it('announces a created booking, without activating it', function (): void {
        // Arrange
        EventBus::fake([BookingCreated::class, BookingActivated::class]);
        $event = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addMonth()]);
        $participant = User::factory()->create();

        // Act
        $booking = app(StoreAction::class)->handle(UserActor::ofUser($participant->id), $event->id);

        // Assert
        EventBus::assertDispatched(BookingCreated::class, fn (BookingCreated $created): bool => $created->bookingId === $booking->id && $created->eventId === $event->id && $created->userId === $participant->id);
        EventBus::assertNotDispatched(BookingActivated::class);
    });

    it('announces an activation once the host records the deposit', function (): void {
        // Arrange
        EventBus::fake([BookingActivated::class]);
        $event = Event::factory()->create(['state' => EventStatus::Published]);
        $booking = Booking::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        app(RecordDepositPaymentAction::class)->handle(new SystemActor(), $booking->id, $event->deposit);

        // Assert
        EventBus::assertDispatched(BookingActivated::class, fn (BookingActivated $activated): bool => $activated->bookingId === $booking->id);
    });

    it('announces a cancelled booking', function (): void {
        // Arrange
        EventBus::fake([BookingCancelled::class]);
        $booking = Booking::factory()->create(['state' => BookingStatus::Active]);

        // Act
        app(CancelAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        EventBus::assertDispatched(BookingCancelled::class, fn (BookingCancelled $cancelled): bool => $cancelled->bookingId === $booking->id && $cancelled->eventId === $booking->event_id);
    });

    it('announces a finished booking', function (): void {
        // Arrange
        EventBus::fake([BookingDone::class]);
        $event = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDay()]);
        $booking = Booking::factory()->for($event, 'event')->create(['state' => BookingStatus::Active]);

        // Act
        app(DoneAction::class)->handle(new SystemActor(), $booking->id);

        // Assert
        EventBus::assertDispatched(BookingDone::class, fn (BookingDone $done): bool => $done->bookingId === $booking->id);
    });
});
