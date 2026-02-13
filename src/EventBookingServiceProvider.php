<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{DB, Event};
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\Listeners\{ApplyBookingState, DecreaseBookingRemaining, DecreaseEventSpot};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\{
    EventRepository,
    EventRepositoryInterface
};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Booking\{
    EventBookingRepository,
    EventBookingRepositoryInterface
};

class EventBookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        //        $this->configureUrl();
        $this->configureModels();
        $this->configureCommands();
        $this->configureMigration();
        $this->configureContractToConcrete();
        $this->configureEventListener();
    }

    private function configureContractToConcrete(): void
    {
        $this->app->bind(
            EventRepositoryInterface::class,
            EventRepository::class
        );
        $this->app->bind(
            EventBookingRepositoryInterface::class,
            EventBookingRepository::class
        );
    }

    private function configureMigration(): void
    {
        /** @see https://laravel.com/docs/12.x/packages */
        //        $this->publishesMigrations([
        //            __DIR__ . '/../database/migrations' => database_path('migrations'),
        //        ]);
        //        DB::whenQueryingForLongerThan();
        $this->loadMigrationsFrom($this->app->databasePath('migrations'));
    }

    private function configureCommands(): void
    {
        DB::prohibitDestructiveCommands(
            $this->app->environment('production'),
        );
    }

    private function configureModels(): void
    {
        Model::shouldBeStrict();
        Model::preventLazyLoading(! $this->app->environment('production'));
    }

    private function configureEventListener(): void
    {
        Event::listen(
            TargetedEvent::class,
            DecreaseEventSpot::class,
        );

        Event::listen(
            TargetedBooking::class,
            DecreaseBookingRemaining::class,
        );

        Event::listen(
            TargetedBooking::class,
            ApplyBookingState::class,
        );
    }

    //    private function configureUrl(): void
    //    {
    //        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
    //        if ($this->app->isProduction()) {
    //            URL::forceScheme('https');
    //        }
    //    }
}
