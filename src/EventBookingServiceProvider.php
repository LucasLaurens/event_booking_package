<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Support\ServiceProvider;

final class EventBookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /** @see https://laravel.com/docs/12.x/packages */
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->publishesMigrations([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ]);
    }
}
