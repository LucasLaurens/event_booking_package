<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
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
        $this->loadMigrationsFrom($this->app->databasePath('migrations'));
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
}
