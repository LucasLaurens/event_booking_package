<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\DomainEvents\BookingCancelled;
use LucasLaurens\EventBooking\Application\UseCases\Event\CloseEventAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidTransition, NotEventOwner};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

describe('Close an event', function (): void {
    it('closes the event with its reason and cancels its open bookings, refunded in full', function (): void {
        // Arrange
        EventBus::fake([BookingCancelled::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addDay()]);
        $active = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Active, 'total' => 5_000]);
        PaymentRecord::factory()->succeeded()->create(['booking_id' => $active->id, 'amount' => 5_000]);
        $pending = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'total' => 0]);
        $alreadyCancelled = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Cancelled, 'total' => 5_000, 'refund_due' => 0]);
        $reason = fake()->sentence();

        // Act
        app(CloseEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id, $reason);

        // Assert
        $this->assertDatabaseHas('events', ['id' => $event->id, 'state' => EventStatus::Closed->value, 'closing_reason' => $reason]);
        $this->assertDatabaseHas('bookings', ['id' => $active->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 5_000, 'cancellation_reason' => $reason]);
        $this->assertDatabaseHas('bookings', ['id' => $pending->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 0]);
        $this->assertDatabaseHas('bookings', ['id' => $alreadyCancelled->id, 'refund_due' => 0]);
        EventBus::assertDispatchedTimes(BookingCancelled::class, 2);
    });

    it('refuses to close a draft event', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft]);

        // Act & Assert
        expect(fn () => app(CloseEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(InvalidTransition::class);
    });

    it('refuses it from someone else than the owner', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $stranger = User::factory()->create();

        // Act & Assert
        expect(fn () => app(CloseEventAction::class)->handle(UserActor::ofUser($stranger->id), $event->id))
            ->toThrow(NotEventOwner::class);
    });
});
