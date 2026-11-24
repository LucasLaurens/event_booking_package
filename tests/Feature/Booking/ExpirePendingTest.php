<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\DomainEvents\BookingCancelled;
use LucasLaurens\EventBooking\Domain\Entities\Booking as BookingEntity;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\ExpirePendingBookingsAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Expire pending bookings', function (): void {
    it('cancels the unpaid bookings whose pending expiry ran out, and gives their spot back', function (): void {
        // Arrange
        EventBus::fake([BookingCancelled::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addMonth(), 'pending_expiry_hours' => 24, 'threshold' => 10, 'remaining' => 8]);
        $overdue = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'created_at' => now()->subHours(25)]);
        $fresh = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'created_at' => now()->subHour()]);

        // Act
        $expiredCount = app(ExpirePendingBookingsAction::class)->handle(new SystemActor());

        // Assert
        expect($expiredCount)->toBe(1);
        $this->assertDatabaseHas('bookings', ['id' => $overdue->id, 'state' => BookingStatus::Cancelled->value, 'cancellation_reason' => BookingEntity::EXPIRY_REASON]);
        $this->assertDatabaseHas('bookings', ['id' => $fresh->id, 'state' => BookingStatus::Pending->value]);
        $this->assertDatabaseHas('events', ['id' => $event->id, 'remaining' => 9]);
        EventBus::assertDispatched(BookingCancelled::class, fn (BookingCancelled $cancelled): bool => $cancelled->bookingId === $overdue->id);
    });

    it('cancels an unpaid booking once its event has started, even if booked minutes ago', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subMinutes(5), 'pending_expiry_hours' => 24]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'created_at' => now()->subMinutes(30)]);

        // Act
        app(ExpirePendingBookingsAction::class)->handle(new SystemActor());

        // Assert
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'state' => BookingStatus::Cancelled->value]);
    });
});
