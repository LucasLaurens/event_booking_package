<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{DB, URL};

final class EventBookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureUrl();
        $this->configureModels();
        //        $this->configureCommands();
        $this->configureMigration();
    }

    private function configureMigration(): void
    {
        /** @see https://laravel.com/docs/12.x/packages */
        //        $this->publishesMigrations([
        //            __DIR__ . '/../database/migrations' => database_path('migrations'),
        //        ]);
        //        DB::whenQueryingForLongerThan();
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    //    private function configureCommands(): void
    //    {
    //        DB::prohibitDestructiveCommands(
    //            $this->app->isProduction(),
    //        );
    //    }

    private function configureModels(): void
    {
        Model::shouldBeStrict();
        //        Model::preventLazyLoading(! $this->app->isProduction());
    }

    private function configureUrl(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        //        if ($this->app->isProduction()) {
        //            URL::forceScheme('https');
        //        }
    }
}
