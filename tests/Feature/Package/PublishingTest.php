<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

describe('Publishing', function (): void {
    it('publishes the package configuration into the host', function (): void {
        // Arrange
        $publishedConfig = config_path('event-booking.php');
        File::delete($publishedConfig);

        // Act
        $exitCode = $this->artisan('vendor:publish', ['--tag' => 'event-booking-config'])->run();

        // Assert
        expect($exitCode)->toBe(0)
            ->and($publishedConfig)->toBeFile();

        File::delete($publishedConfig);
    });

    it('publishes the package migrations into the host', function (): void {
        // Arrange
        $findPublishedMigrations = fn (): array => [
            ...File::glob(database_path('migrations/*_create_events_table.php')),
            ...File::glob(database_path('migrations/*_create_bookings_table.php')),
            ...File::glob(database_path('migrations/*_create_payments_table.php')),
            ...File::glob(database_path('migrations/*_create_refunds_table.php')),
        ];
        File::delete($findPublishedMigrations());

        // Act
        $exitCode = $this->artisan('vendor:publish', ['--tag' => 'event-booking-migrations'])->run();

        // Assert
        expect($exitCode)->toBe(0)
            ->and($findPublishedMigrations())->toHaveCount(4);

        File::delete($findPublishedMigrations());
    });
});
