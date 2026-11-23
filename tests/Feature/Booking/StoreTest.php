<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\StoreAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Domain\Exceptions\{EventAlreadyPassed, EventFullyBooked, EventNotBookable, OwnerCannotBook};

describe('Store an event booking', function (): void {
    it('books a spot that stays pending until the deposit is paid', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Published, 'threshold' => 10, 'remaining' => 10]);
        $participant = User::factory()->create();

        // Act
        $response = app(StoreAction::class)->handle(UserActor::ofUser($participant->id), $event->id);

        // Assert
        expect($response)->toBeInstanceOf(BookingResponse::class)
            ->and($response->eventId)->toBe($event->id)
            ->and($response->userId)->toBe($participant->id)
            ->and($response->total)->toBe(0)
            ->and($response->remaining)->toBe($event->price)
            ->and($response->state)->toBe(BookingStatus::Pending);
        $this->assertDatabaseHas('events', ['id' => $event->id, 'remaining' => 9]);
        $this->assertDatabaseHas('bookings', [
            'id' => $response->id,
            'user_id' => $participant->id,
            'state' => BookingStatus::Pending->value,
        ]);
    });

    it('refuses a booking', function (Closure $buildEvent, string $expectedException): void {
        // Arrange
        $event = $buildEvent();
        $participant = User::factory()->create();

        // Act & Assert
        expect(fn () => app(StoreAction::class)->handle(UserActor::ofUser($participant->id), $event->id))
            ->toThrow($expectedException);
    })->with([
        'event already passed' => [fn () => Event::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subYear()]), EventAlreadyPassed::class],
        'no spot left' => [fn () => Event::factory()->create(['state' => EventStatus::Published, 'remaining' => 0]), EventFullyBooked::class],
        'event not published' => [fn () => Event::factory()->create(['state' => EventStatus::Draft]), EventNotBookable::class],
    ]);

    it('refuses to let the owner book their own event', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Published]);

        // Act & Assert
        expect(fn () => app(StoreAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(OwnerCannotBook::class);
    });
});
