<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\DomainEvents\EventDone;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Sweep command', function (): void {
    it('catches up on every published event whose day is over, and expires unpaid bookings', function (): void {
        // Arrange
        $lastWeek = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subWeek()]);
        $yesterday = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDay()->startOfDay()->addHours(10)]);
        $upcoming = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeek(), 'pending_expiry_hours' => 24]);
        $draft = EventRecord::factory()->create(['state' => EventStatus::Draft, 'scheduled_at' => now()->subWeek()]);
        $overdue = BookingRecord::factory()->for($upcoming, 'event')->create(['state' => BookingStatus::Pending, 'created_at' => now()->subDays(2)]);

        // Act
        $exitCode = $this->artisan('event-booking:sweep')->run();

        // Assert
        expect($exitCode)->toBe(0);
        $this->assertDatabaseHas('events', ['id' => $lastWeek->id, 'state' => EventStatus::Done->value]);
        $this->assertDatabaseHas('events', ['id' => $yesterday->id, 'state' => EventStatus::Done->value]);
        $this->assertDatabaseHas('events', ['id' => $upcoming->id, 'state' => EventStatus::Published->value]);
        $this->assertDatabaseHas('events', ['id' => $draft->id, 'state' => EventStatus::Draft->value]);
        $this->assertDatabaseHas('bookings', ['id' => $overdue->id, 'state' => BookingStatus::Cancelled->value]);
    });

    it('changes nothing and announces nothing when run twice', function (): void {
        // Arrange
        EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subWeek()]);
        $this->artisan('event-booking:sweep')->run();
        EventBus::fake([EventDone::class]);

        // Act
        $exitCode = $this->artisan('event-booking:sweep')->run();

        // Assert
        expect($exitCode)->toBe(0);
        EventBus::assertNotDispatched(EventDone::class);
    });
});
