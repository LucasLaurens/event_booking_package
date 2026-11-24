<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Domain\Events\EventRescheduled;
use LucasLaurens\EventBooking\Domain\Exceptions\NotEventOwner;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\{EventUpdatingInput, UpdateAction};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventFrozen, InvalidCapacity, PriceFrozen, ScheduleInPast};

describe('Update an event', function (): void {
    it('successfully update an existing event', function (EventRecord $event, User $owner, array $updatingData): void {
        // Arrange
        $updatingInput = new EventUpdatingInput(
            id: $event->id,
            name: $updatingData['name'],
            description: $updatingData['description'],
            scheduledAt: $updatingData['scheduled_at'],
            price: $updatingData['price'],
            deposit: $updatingData['deposit'],
            threshold: $updatingData['threshold'],
            cancellationWindowHours: $cancellationWindowHours = fake()->numberBetween(1, 120),
            pendingExpiryHours: fake()->numberBetween(1, 48),
            location: $location = fake()->address(),
        );

        // Act
        $response = app(UpdateAction::class)->handle(UserActor::ofUser($owner->id), $updatingInput);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->id)->toBe($event->id)
            ->and($response->name)->toBe($updatingData['name'])
            ->and($response->deposit)->toBe($updatingData['deposit'])
            ->and($response->state)->toBe(EventStatus::Draft)
            ->and($response->ownerId)->toBe($owner->id)
            ->and($response->location)->toBe($location);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $updatingData['name'],
            'description' => $updatingData['description'],
            'location' => $location,
            'scheduled_at' => $updatingData['scheduled_at']->format('Y-m-d H:i:s'),
            'price' => $updatingData['price'],
            'deposit' => $updatingData['deposit'],
            'state' => EventStatus::Draft->value,
            'threshold' => $updatingData['threshold'],
            'remaining' => $updatingData['threshold'],
            'cancellation_window_hours' => $cancellationWindowHours,
            'owner_id' => $owner->id,
        ]);
    })->with('update_event_success');

    it('refuses an update from someone else than the owner', function (): void {
        // Arrange
        $event = EventRecord::factory()->create();
        $stranger = User::factory()->create();
        $updatingInput = new EventUpdatingInput(
            id: $event->id,
            name: fake()->words(3, true),
            scheduledAt: now()->addMonth(),
            price: $event->price,
            deposit: $event->deposit,
            threshold: $event->threshold,
            cancellationWindowHours: $event->cancellation_window_hours,
            pendingExpiryHours: $event->pending_expiry_hours,
        );

        // Act & Assert
        expect(fn () => app(UpdateAction::class)->handle(UserActor::ofUser($stranger->id), $updatingInput))
            ->toThrow(NotEventOwner::class);
    });

    it('announces a new date to the participants of a published event and keeps the taken spots', function (): void {
        // Arrange
        EventBus::fake([EventRescheduled::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'threshold' => 10, 'remaining' => 7, 'scheduled_at' => now()->addMonth()]);

        // Act
        $response = app(UpdateAction::class)->handle(UserActor::ofUser($event->owner_id), buildUpdatingInput($event, ['scheduledAt' => now()->addMonths(2), 'threshold' => 12]));

        // Assert
        expect($response->remaining)->toBe(9);
        EventBus::assertDispatched(EventRescheduled::class, fn (EventRescheduled $rescheduled): bool => $rescheduled->eventId === $event->id);
    });

    it('refuses an update', function (EventStatus $state, int $remaining, array $changes, string $expectedException): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => $state, 'threshold' => 10, 'remaining' => $remaining, 'scheduled_at' => now()->addMonth()]);

        // Act & Assert
        expect(fn () => app(UpdateAction::class)->handle(UserActor::ofUser($event->owner_id), buildUpdatingInput($event, $changes)))
            ->toThrow($expectedException);
    })->with([
        'closed event' => [EventStatus::Closed, 10, [], EventFrozen::class],
        'done event' => [EventStatus::Done, 10, [], EventFrozen::class],
        'price of a booked event' => [EventStatus::Published, 9, ['price' => 99_999], PriceFrozen::class],
        'capacity below the bookings' => [EventStatus::Published, 4, ['threshold' => 5], InvalidCapacity::class],
        'date in the past' => [EventStatus::Draft, 10, ['scheduledAt' => now()->subDay()], ScheduleInPast::class],
    ]);
});

/**
 * @param array<string, mixed> $changes
 */
function buildUpdatingInput(EventRecord $event, array $changes = []): EventUpdatingInput
{
    return new EventUpdatingInput(...[
        'id' => $event->id,
        'name' => $event->name,
        'scheduledAt' => $event->scheduled_at,
        'price' => $event->price,
        'deposit' => $event->deposit,
        'threshold' => $event->threshold,
        'cancellationWindowHours' => $event->cancellation_window_hours,
        'pendingExpiryHours' => $event->pending_expiry_hours,
        'description' => $event->description,
        ...$changes,
    ]);
}
