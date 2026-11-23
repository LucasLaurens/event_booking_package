<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests;

use Illuminate\Foundation\Application;
use LucasLaurens\EventBooking\EventBookingServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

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

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
