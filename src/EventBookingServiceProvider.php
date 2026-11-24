<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LucasLaurens\EventBooking\Console\SweepCommand;
use LucasLaurens\EventBooking\Application\Queries\EventQueries;
use LucasLaurens\EventBooking\Infrastructure\Clock\CarbonClock;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Config\ConfigHostSettings;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Infrastructure\Events\LaravelDomainEventDispatcher;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\EloquentEventQueries;
use LucasLaurens\EventBooking\Infrastructure\Authorization\{BookingPolicy, EventPolicy};
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\{EventMustBeUpdatable, UpdateAction};
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, HostSettings, TransactionRunner};
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\{EventMustBeStorable, StoreAction as StoreEventAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\{EventBookingMustBeStorable, StoreAction as BookEventAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\{DatabaseTransactionRunner, EloquentBookingGateway, EloquentEventGateway};
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\{ExportUserDataAction, ForgetUserAction, UserDataMustBeExported, UserMustBeForgotten};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingStateMustBeMutable, CancelAction, DepositPaymentMustBeRecordable, ExpirePendingBookingsAction, PendingBookingsMustExpire, RecordDepositPaymentAction};
use LucasLaurens\EventBooking\Application\UseCases\Event\{CloseAction, DueEventsMustFinish, EventMustBeClosable, EventMustBeFinishable, EventStateMustBeMutable, FinishDueEventsAction, FinishEventAction, PublishAction};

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
        $this->configurePolicies();
        $this->configureCommands();
    }

    private function configureContractToConcrete(): void
    {
        $this->app->bind(EventGateway::class, EloquentEventGateway::class);
        $this->app->bind(BookingGateway::class, EloquentBookingGateway::class);
        $this->app->bind(TransactionRunner::class, DatabaseTransactionRunner::class);
        $this->app->bind(DomainEventDispatcher::class, LaravelDomainEventDispatcher::class);
        $this->app->bind(HostSettings::class, ConfigHostSettings::class);
        $this->app->bind(Clock::class, CarbonClock::class);
        $this->app->bind(EventQueries::class, EloquentEventQueries::class);
        $this->configureActions();
    }

    /**
     * Hosts inject actions through their interfaces: each one must resolve.
     */
    private function configureActions(): void
    {
        $this->app->bind(EventMustBeStorable::class, StoreEventAction::class);
        $this->app->bind(EventMustBeUpdatable::class, UpdateAction::class);
        $this->app->bind(EventStateMustBeMutable::class, PublishAction::class);
        $this->app->bind(EventMustBeClosable::class, CloseAction::class);
        $this->app->bind(EventMustBeFinishable::class, FinishEventAction::class);
        $this->app->bind(DueEventsMustFinish::class, FinishDueEventsAction::class);
        $this->app->bind(EventBookingMustBeStorable::class, BookEventAction::class);
        $this->app->bind(BookingStateMustBeMutable::class, CancelAction::class);
        $this->app->bind(DepositPaymentMustBeRecordable::class, RecordDepositPaymentAction::class);
        $this->app->bind(PendingBookingsMustExpire::class, ExpirePendingBookingsAction::class);
        $this->app->bind(UserMustBeForgotten::class, ForgetUserAction::class);
        $this->app->bind(UserDataMustBeExported::class, ExportUserDataAction::class);
    }

    private function configurePolicies(): void
    {
        /** @var class-string $eventModel */
        $eventModel = config('event-booking.models.event');
        /** @var class-string $bookingModel */
        $bookingModel = config('event-booking.models.booking');

        Gate::policy($eventModel, EventPolicy::class);
        Gate::policy($bookingModel, BookingPolicy::class);
        Gate::policy(EventResponse::class, EventPolicy::class);
        Gate::policy(BookingResponse::class, BookingPolicy::class);
    }

    private function configureCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SweepCommand::class]);
        }
    }

    private function configureMigration(): void
    {
        $this->publishesMigrations(
            [__DIR__ . '/../database/migrations' => database_path('migrations')],
            'event-booking-migrations',
        );
    }
}
