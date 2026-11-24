<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Event\FinishEventAction;
use LucasLaurens\EventBooking\Domain\Exceptions\{EventNotYetPassed, NotEventOwner};
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingCancelled, BookingDone, EventDone};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Finish an event', function (): void {
    it('finishes the event, its active bookings, and cancels the bookings never paid', function (): void {
        // Arrange
        EventBus::fake([EventDone::class, BookingDone::class, BookingCancelled::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDays(2)]);
        $active = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Active, 'total' => 5_000]);
        $pending = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'total' => 0]);

        // Act
        app(FinishEventAction::class)->handle(new SystemActor(), $event->id);

        // Assert
        $this->assertDatabaseHas('events', ['id' => $event->id, 'state' => EventStatus::Done->value]);
        $this->assertDatabaseHas('bookings', ['id' => $active->id, 'state' => BookingStatus::Done->value]);
        $this->assertDatabaseHas('bookings', ['id' => $pending->id, 'state' => BookingStatus::Cancelled->value, 'refund_due' => 0]);
        EventBus::assertDispatched(EventDone::class, fn (EventDone $done): bool => $done->eventId === $event->id);
        EventBus::assertDispatched(BookingDone::class, fn (BookingDone $done): bool => $done->bookingId === $active->id);
        EventBus::assertDispatched(BookingCancelled::class, fn (BookingCancelled $cancelled): bool => $cancelled->bookingId === $pending->id);
    });

    it('lets the owner finish their event', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDays(2)]);

        // Act
        app(FinishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id);

        // Assert
        $this->assertDatabaseHas('events', ['id' => $event->id, 'state' => EventStatus::Done->value]);
    });

    it('refuses to finish an event whose day is not over', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addHour()]);

        // Act & Assert
        expect(fn () => app(FinishEventAction::class)->handle(new SystemActor(), $event->id))->toThrow(EventNotYetPassed::class);
    });

    it('refuses a finish from a participant', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDays(2)]);

        // Act & Assert
        expect(fn () => app(FinishEventAction::class)->handle(UserActor::ofUser(User::factory()->create()->id), $event->id))
            ->toThrow(NotEventOwner::class);
    });
});
