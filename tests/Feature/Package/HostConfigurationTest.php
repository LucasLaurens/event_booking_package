<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use LucasLaurens\EventBooking\EventBookingServiceProvider;

describe('Host configuration', function (): void {
    it('leaves the host Eloquent strictness untouched once the package is booted', function (): void {
        // Act & Assert
        expect(Model::preventsLazyLoading())->toBeFalse()
            ->and(Model::preventsSilentlyDiscardingAttributes())->toBeFalse()
            ->and(Model::preventsAccessingMissingAttributes())->toBeFalse();
    });

    it('lets a production host run destructive database commands', function (): void {
        // Arrange
        app()->detectEnvironment(fn (): string => 'production');
        (new EventBookingServiceProvider(app()))->boot();

        // Act
        $command = $this->artisan('migrate:rollback', ['--pretend' => true, '--force' => true]);

        // Assert
        $command->assertSuccessful();
    });
});
