<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Application\Queries\{EventPage, EventQueries};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

describe('Event queries', function (): void {
    it('pages through the published events, soonest first', function (): void {
        // Arrange
        $later = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeeks(3)]);
        $sooner = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeek()]);
        $latest = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addWeeks(5)]);
        EventRecord::factory()->create(['state' => EventStatus::Draft]);

        // Act
        $firstPage = app(EventQueries::class)->paginatePublished(page: 1, perPage: 2);
        $secondPage = app(EventQueries::class)->paginatePublished(page: 2, perPage: 2);

        // Assert
        expect($firstPage)->toBeInstanceOf(EventPage::class)
            ->and($firstPage->total)->toBe(3)
            ->and(array_map(fn (EventResponse $event): int => $event->id, $firstPage->events))->toBe([$sooner->id, $later->id])
            ->and(array_map(fn (EventResponse $event): int => $event->id, $secondPage->events))->toBe([$latest->id]);
    });

    it('lists the events of one owner', function (): void {
        // Arrange
        $owner = User::factory()->create();
        $owned = EventRecord::factory()->count(2)->for($owner, 'owner')->create();
        EventRecord::factory()->create();

        // Act
        $events = app(EventQueries::class)->listOwnedBy($owner->id);

        // Assert
        expect(array_map(fn (EventResponse $event): int => $event->id, $events))->toEqualCanonicalizing($owned->pluck('id')->all());
    });
});
