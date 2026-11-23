<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests;

use Illuminate\Foundation\Application;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\EventBookingServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

use function Orchestra\Testbench\default_migration_path;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [EventBookingServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('event-booking.user_model', User::class);
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(default_migration_path());
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
