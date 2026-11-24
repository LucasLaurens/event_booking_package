<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{File, Schema};
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

describe('Migrations', function (): void {
    it('creates the tables under the names configured by the host', function (): void {
        // Arrange
        config([
            'event-booking.table_names.events' => 'gatherings',
            'event-booking.table_names.bookings' => 'reservations',
        ]);
        $packageMigrations = File::glob(__DIR__ . '/../../../database/migrations/*.php');

        // Act
        foreach ($packageMigrations as $migration) {
            (require $migration)->up();
        }

        // Assert
        expect(Schema::hasTable('gatherings'))->toBeTrue()
            ->and(Schema::hasTable('reservations'))->toBeTrue();
    });

    it('refuses to delete a host user who still owns an event', function (): void {
        // Arrange
        $owner = User::factory()->create();
        EventRecord::factory()->for($owner, 'owner')->create();

        // Act & Assert
        expect(fn () => $owner->delete())->toThrow(QueryException::class);
    });
});
