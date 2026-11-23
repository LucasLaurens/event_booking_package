<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use LucasLaurens\EventBooking\Application\TransactionRunner;
use LucasLaurens\EventBooking\Domain\Events\{TargetedBooking, TargetedEvent};
use LucasLaurens\EventBooking\Application\Gateways\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\Listeners\{ApplyBookingState, DecreaseBookingRemaining, DecreaseEventSpot};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\{DatabaseTransactionRunner, EloquentBookingGateway, EloquentEventGateway};

final class EventBookingServiceProvider extends ServiceProvider
{
    private const CONFIG_FILE = __DIR__ . '/../config/event-booking.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG_FILE, 'event-booking');
    }

    public function boot(): void
    {
        $this->publishes([self::CONFIG_FILE => config_path('event-booking.php')], 'event-booking-config');
        $this->configureMigration();
        $this->configureContractToConcrete();
        $this->configureEventListener();
    }

    private function configureContractToConcrete(): void
    {
        $this->app->bind(EventGateway::class, EloquentEventGateway::class);
        $this->app->bind(BookingGateway::class, EloquentBookingGateway::class);
        $this->app->bind(TransactionRunner::class, DatabaseTransactionRunner::class);
    }

    private function configureMigration(): void
    {
        $this->publishesMigrations(
            [__DIR__ . '/../database/migrations' => database_path('migrations')],
            'event-booking-migrations',
        );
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
