<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Tests\Integration\RenamedTablesTestCase;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction;
use LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

uses(RenamedTablesTestCase::class, RefreshDatabase::class);

it('stores events in the table the host configured', function (): void {
    // Arrange
    $owner = User::factory()->create();
    $name = fake()->words(3, true);

    // Act
    app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), new CreateEventInput(
        name: $name,
        scheduledAt: now()->addMonth(),
        price: fake()->numberBetween(2_500, 5_000),
        deposit: fake()->numberBetween(500, 2_000),
        capacity: 10,
    ));

    // Assert
    $this->assertDatabaseHas(RenamedTablesTestCase::EVENTS_TABLE, ['name' => $name]);
});

it('stores payments in the table the host configured', function (): void {
    // Arrange
    $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
    $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

    // Act
    $response = app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

    // Assert
    $this->assertDatabaseHas(RenamedTablesTestCase::PAYMENTS_TABLE, ['id' => $response->paymentId, 'booking_id' => $booking->id]);
});

it('stores refunds in the table the host configured', function (): void {
    // Arrange
    $event = EventRecord::factory()->create(['state' => EventStatus::Published, 'scheduled_at' => now()->addMonth()]);
    $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Active, 'total' => $event->deposit]);
    $payment = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => $event->deposit]);

    // Act
    app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

    // Assert
    $this->assertDatabaseHas(RenamedTablesTestCase::REFUNDS_TABLE, ['payment_id' => $payment->id, 'amount' => $event->deposit]);
});
