<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Application\UseCases\Event\FinishDueEventsAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

describe('Finish due events', function (): void {
    it('finishes every published event whose day is over and says how many', function (): void {
        // Arrange
        $due = EventRecord::factory()->count(2)->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subDays(2)]);
        $upcoming = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addDay()]);

        // Act
        $finishedCount = app(FinishDueEventsAction::class)->handle(new SystemActor());

        // Assert
        expect($finishedCount)->toBe(2);
        foreach ($due as $event) {
            $this->assertDatabaseHas('events', ['id' => $event->id, 'state' => EventStatus::Done->value]);
        }
        $this->assertDatabaseHas('events', ['id' => $upcoming->id, 'state' => EventStatus::Published->value]);
    });
});
