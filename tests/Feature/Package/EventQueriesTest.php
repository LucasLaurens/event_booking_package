<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Statuses\{EventStatus, RefundStatus};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\Queries\{EventPage, EventQueries, EventRefunds, RefundTally};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};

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

    it('counts and sums the refunds of one event by status', function (): void {
        // Arrange
        $event = EventRecord::factory()->create();
        $refundOf = fn (EventRecord $of, RefundStatus $status, int $amount): RefundRecord => RefundRecord::factory()->create([
            'payment_id' => PaymentRecord::factory()->succeeded()->create(['booking_id' => BookingRecord::factory()->for($of, 'event')]),
            'state' => $status,
            'amount' => $amount,
        ]);
        $refundOf($event, RefundStatus::Pending, 1_000);
        $refundOf($event, RefundStatus::Pending, 2_500);
        $refundOf($event, RefundStatus::Succeeded, 4_000);
        $refundOf(EventRecord::factory()->create(), RefundStatus::Failed, fake()->numberBetween(1, 9_999));

        // Act
        $refunds = app(EventQueries::class)->summarizeRefundsOf($event->id);

        // Assert
        expect($refunds)->toEqual(new EventRefunds(
            pending: new RefundTally(count: 2, amountCents: 3_500),
            succeeded: new RefundTally(count: 1, amountCents: 4_000),
            failed: new RefundTally(count: 0, amountCents: 0),
        ));
    });
});
