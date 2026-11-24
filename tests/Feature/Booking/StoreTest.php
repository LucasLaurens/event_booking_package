<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event as EventBus;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\DomainEvents\BookingActivated;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookEventAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction;
use LucasLaurens\EventBooking\Domain\Exceptions\{AlreadyBooked, EventAlreadyPassed, EventFullyBooked, EventNotBookable, OwnerCannotBook};

describe('Store an event booking', function (): void {
    it('books a spot that stays pending until the deposit is paid', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'threshold' => 10, 'remaining' => 10]);
        $participant = User::factory()->create();

        // Act
        $response = app(BookEventAction::class)->handle(UserActor::ofUser($participant->id), $event->id);

        // Assert
        expect($response)->toBeInstanceOf(BookingResponse::class)
            ->and($response->eventId)->toBe($event->id)
            ->and($response->userId)->toBe($participant->id)
            ->and($response->amountPaid)->toBe(0)
            ->and($response->balance)->toBe($event->price)
            ->and($response->status)->toBe(BookingStatus::Pending);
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
        expect(fn () => app(BookEventAction::class)->handle(UserActor::ofUser($participant->id), $event->id))
            ->toThrow($expectedException);
    })->with([
        'event already passed' => [fn () => EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subYear()]), EventAlreadyPassed::class],
        'no spot left' => [fn () => EventRecord::factory()->create(['state' => EventStatus::Published, 'remaining' => 0]), EventFullyBooked::class],
        'event not published' => [fn () => EventRecord::factory()->create(['state' => EventStatus::Draft]), EventNotBookable::class],
    ]);

    it('refuses to let the owner book their own event', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);

        // Act & Assert
        expect(fn () => app(BookEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(OwnerCannotBook::class);
    });

    it('refuses a second open booking of the same participant on the same event', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $participant = UserActor::ofUser(User::factory()->create()->id);
        app(BookEventAction::class)->handle($participant, $event->id);

        // Act & Assert
        expect(fn () => app(BookEventAction::class)->handle($participant, $event->id))->toThrow(AlreadyBooked::class);
    });

    it('lets a participant book again after cancelling, and lets someone else book too', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addMonth()]);
        $participant = UserActor::ofUser(User::factory()->create()->id);
        $first = app(BookEventAction::class)->handle($participant, $event->id);
        app(CancelBookingAction::class)->handle($participant, $first->id);

        // Act
        $again = app(BookEventAction::class)->handle($participant, $event->id);
        $other = app(BookEventAction::class)->handle(UserActor::ofUser(User::factory()->create()->id), $event->id);

        // Assert
        expect($again->status)->toBe(BookingStatus::Pending)
            ->and($other->status)->toBe(BookingStatus::Pending);
    });

    it('activates the booking straight away when the event asks no deposit', function (): void {
        // Arrange
        EventBus::fake([BookingActivated::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'deposit' => 0]);
        $participant = User::factory()->create();

        // Act
        $response = app(BookEventAction::class)->handle(UserActor::ofUser($participant->id), $event->id);

        // Assert
        expect($response->status)->toBe(BookingStatus::Active);
        EventBus::assertDispatched(BookingActivated::class, fn (BookingActivated $activated): bool => $activated->bookingId === $response->id);
    });

    it('stays bookable until the event starts, the same day included', function (): void {
        // Arrange
        $laterToday = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addHours(2)]);
        $startedAnHourAgo = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->subHour()]);
        $participant = UserActor::ofUser(User::factory()->create()->id);

        // Act & Assert
        expect(app(BookEventAction::class)->handle($participant, $laterToday->id)->status)->toBe(BookingStatus::Pending)
            ->and(fn () => app(BookEventAction::class)->handle($participant, $startedAnHourAgo->id))->toThrow(EventAlreadyPassed::class);
    });
});
