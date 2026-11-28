<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{File, Schema};
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};

describe('Migrations', function (): void {
    it('creates the tables under the names configured by the host', function (): void {
        // Arrange
        config([
            'event-booking.table_names.events' => 'gatherings',
            'event-booking.table_names.bookings' => 'reservations',
            'event-booking.table_names.payments' => 'settlements',
            'event-booking.table_names.refunds' => 'reimbursements',
        ]);
        $packageMigrations = File::glob(__DIR__ . '/../../../database/migrations/*.php');

        // Act
        foreach ($packageMigrations as $migration) {
            (require $migration)->up();
        }

        // Assert
        expect(Schema::hasTable('gatherings'))->toBeTrue()
            ->and(Schema::hasTable('reservations'))->toBeTrue()
            ->and(Schema::hasTable('settlements'))->toBeTrue()
            ->and(Schema::hasTable('reimbursements'))->toBeTrue();
    });

    it('indexes the payments table for duplicate reports, the summary join, the sweep and the purge', function (): void {
        // Act
        $indexes = array_values(array_map(
            fn (array $index): array => ['columns' => $index['columns'], 'unique' => $index['unique']],
            Schema::getIndexes('payments'),
        ));

        // Assert
        expect($indexes)->toEqualCanonicalizing([
            ['columns' => ['id'], 'unique' => true],
            ['columns' => ['provider', 'provider_reference'], 'unique' => true],
            ['columns' => ['booking_id'], 'unique' => false],
            ['columns' => ['state'], 'unique' => false],
            ['columns' => ['settled_at'], 'unique' => false],
        ]);
    });

    it('indexes the refunds table for duplicate reports, the summary join and the requests to send again', function (): void {
        // Act
        $indexes = array_values(array_map(
            fn (array $index): array => ['columns' => $index['columns'], 'unique' => $index['unique']],
            Schema::getIndexes('refunds'),
        ));

        // Assert
        expect($indexes)->toEqualCanonicalizing([
            ['columns' => ['id'], 'unique' => true],
            ['columns' => ['provider', 'provider_reference'], 'unique' => true],
            ['columns' => ['payment_id'], 'unique' => false],
            ['columns' => ['state', 'requested_at'], 'unique' => false],
        ]);
    });

    it('indexes the events table for the published listing, the due events and the owner listing', function (): void {
        // Act
        $indexes = array_values(array_map(
            fn (array $index): array => ['columns' => $index['columns'], 'unique' => $index['unique']],
            Schema::getIndexes('events'),
        ));

        // Assert
        expect($indexes)->toEqualCanonicalizing([
            ['columns' => ['id'], 'unique' => true],
            ['columns' => ['state', 'scheduled_at'], 'unique' => false],
            ['columns' => ['owner_id', 'scheduled_at'], 'unique' => false],
        ]);
    });

    it('indexes the bookings table for the open bookings of an event or a user and the pending expiry', function (): void {
        // Act
        $indexes = array_values(array_map(
            fn (array $index): array => ['columns' => $index['columns'], 'unique' => $index['unique']],
            Schema::getIndexes('bookings'),
        ));

        // Assert
        expect($indexes)->toEqualCanonicalizing([
            ['columns' => ['id'], 'unique' => true],
            ['columns' => ['event_id', 'state'], 'unique' => false],
            ['columns' => ['user_id', 'state'], 'unique' => false],
            ['columns' => ['state'], 'unique' => false],
        ]);
    });

    it('refuses to delete a payment that has a refund', function (): void {
        // Arrange
        $refund = RefundRecord::factory()->create();

        // Act & Assert
        expect(fn () => PaymentRecord::query()->whereKey($refund->payment_id)->delete())->toThrow(QueryException::class);
    });

    it('refuses to delete a booking that has a payment', function (): void {
        // Arrange
        $booking = BookingRecord::factory()->create();
        (new PaymentRecord())->forceFill([
            'id' => fake()->uuid(),
            'booking_id' => $booking->id,
            'amount' => fake()->numberBetween(1_000, 2_000),
            'currency' => fake()->currencyCode(),
            'provider' => fake()->word(),
            'raw_message' => '',
        ])->save();

        // Act & Assert
        expect(fn () => $booking->delete())->toThrow(QueryException::class);
    });

    it('refuses to delete a host user who still owns an event', function (): void {
        // Arrange
        $owner = User::factory()->create();
        EventRecord::factory()->for($owner, 'owner')->create();

        // Act & Assert
        expect(fn () => $owner->delete())->toThrow(QueryException::class);
    });
});
