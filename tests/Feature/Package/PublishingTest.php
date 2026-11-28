<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use LucasLaurens\EventBooking\EventBookingServiceProvider;

describe('Publishing', function (): void {
    beforeEach(function (): void {
        // Testbench's config and database folders are shared by every parallel process:
        // publishing there makes other processes load a file that is deleted under them.
        $this->privateBasePath = sys_get_temp_dir() . '/event-booking-publishing-' . Str::random();
        $this->app->useConfigPath($this->privateBasePath . '/config');
        $this->app->useDatabasePath($this->privateBasePath . '/database');
        $this->app->register(EventBookingServiceProvider::class, force: true);
    });

    afterEach(function (): void {
        File::deleteDirectory($this->privateBasePath);
    });

    it('publishes the package configuration into the host', function (): void {
        // Arrange
        $publishedConfig = config_path('event-booking.php');

        // Act
        $exitCode = $this->artisan('vendor:publish', ['--tag' => 'event-booking-config'])->run();

        // Assert
        expect($exitCode)->toBe(0)
            ->and($publishedConfig)->toBeFile();
    });

    it('publishes every package migration into the host', function (): void {
        // Arrange
        $stripTimestamps = fn (array $migrations): array => array_map(
            fn (string $migration): string => (string) preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', basename($migration)),
            $migrations,
        );
        $packageMigrations = $stripTimestamps(File::glob(__DIR__ . '/../../../database/migrations/*.php'));

        // Act
        $exitCode = $this->artisan('vendor:publish', ['--tag' => 'event-booking-migrations'])->run();

        // Assert
        expect($exitCode)->toBe(0)
            ->and($packageMigrations)->not->toBeEmpty()
            ->and($stripTimestamps(File::glob(database_path('migrations/*.php'))))->toEqualCanonicalizing($packageMigrations);
    });
});
