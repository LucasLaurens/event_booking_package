<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, InvalidTransition};
use LucasLaurens\EventBooking\Application\UseCases\Booking\RecordDepositPaymentAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord};

describe('Record a deposit payment', function (): void {
    it('activates a pending booking once the host records its exact deposit', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'price' => 25_000, 'deposit' => 5_000]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending, 'total' => 0, 'remaining' => 25_000]);

        // Act
        $response = app(RecordDepositPaymentAction::class)->handle(new SystemActor(), $booking->id, 5_000);

        // Assert
        expect($response->status)->toBe(BookingStatus::Active)
            ->and($response->amountPaid)->toBe(5_000)
            ->and($response->balance)->toBe(20_000);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'state' => BookingStatus::Active->value,
            'total' => 5_000,
            'remaining' => 20_000,
        ]);
    });

    it('refuses a payment', function (BookingStatus $state, int $amount, string $expectedException): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'price' => 25_000, 'deposit' => 5_000]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => $state]);

        // Act & Assert
        expect(fn () => app(RecordDepositPaymentAction::class)->handle(new SystemActor(), $booking->id, $amount))
            ->toThrow($expectedException);
    })->with([
        'amount is not the deposit' => [BookingStatus::Pending, 5_001, DepositMismatch::class],
        'booking already active' => [BookingStatus::Active, 5_000, InvalidTransition::class],
    ]);
});
