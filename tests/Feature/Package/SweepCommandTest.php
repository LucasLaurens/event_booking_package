<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Domain\Events\EventDone;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\{Booking, Event};

describe('Sweep command', function (): void {
    it('catches up on every published event whose day is over, and expires unpaid bookings', function (): void {
        // Arrange
        $lastWeek = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subWeek()]);
        $yesterday = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDay()->startOfDay()->addHours(10)]);
        $upcoming = Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeek(), 'pending_expiry_hours' => 24]);
        $draft = Event::factory()->create(['state' => EventStatus::Draft, 'scheduled_at' => now()->subWeek()]);
        $overdue = Booking::factory()->for($upcoming, 'event')->create(['state' => BookingStatus::Pending, 'created_at' => now()->subDays(2)]);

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
        Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subWeek()]);
        $this->artisan('event-booking:sweep')->run();
        EventBus::fake([EventDone::class]);

        // Act
        $exitCode = $this->artisan('event-booking:sweep')->run();

        // Assert
        expect($exitCode)->toBe(0);
        EventBus::assertNotDispatched(EventDone::class);
    });
});
