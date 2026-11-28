<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking;

use UnexpectedValueException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LucasLaurens\EventBooking\Console\SweepCommand;
use LucasLaurens\EventBooking\Application\Queries\EventQueries;
use LucasLaurens\EventBooking\Infrastructure\Clock\CarbonClock;
use LucasLaurens\EventBooking\Infrastructure\Config\ConfigHostSettings;
use LucasLaurens\EventBooking\Infrastructure\Identity\UuidIdentityGenerator;
use LucasLaurens\EventBooking\Infrastructure\Events\LaravelDomainEventDispatcher;
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentProvider};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\EloquentEventQueries;
use LucasLaurens\EventBooking\Infrastructure\Authorization\{BookingPolicy, EventPolicy};
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway, PaymentGateway, RefundGateway};
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, HostSettings, TransactionRunner};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{AbandonStalePaymentsAction, RequestUnsentRefundsAction, StalePaymentsMustBeAbandoned, UnsentRefundsMustBeRequested};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{ConfirmRefundAction, FailRefundAction, RefundMustBeConfirmed, RefundMustBeFailed, RefundMustBeRetried, RetryRefundAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\{DatabaseTransactionRunner, EloquentBookingGateway, EloquentEventGateway, EloquentPaymentGateway, EloquentRefundGateway};
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\{ExportUserDataAction, ForgetUserAction, PaymentRecordsMustBePurged, PurgePaymentRecordsAction, UserDataMustBeExported, UserMustBeForgotten};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{ConfirmPaymentAction, DepositPaymentMustBeStartable, FailPaymentAction, PaymentMustBeConfirmed, PaymentMustBeFailed, StartDepositPaymentAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookEventAction, BookingMustBeCancellable, BookingResponse, CancelBookingAction, EventMustBeBookable, ExpirePendingBookingsAction, PendingBookingsMustExpire};
use LucasLaurens\EventBooking\Application\UseCases\Event\{CloseEventAction, CreateEventAction, DueEventsMustFinish, EventMustBeClosable, EventMustBeCreatable, EventMustBeFinishable, EventMustBePublishable, EventMustBeUpdatable, EventResponse, FinishDueEventsAction, FinishEventAction, PublishEventAction, UpdateEventAction};

final class EventBookingServiceProvider extends ServiceProvider
{
    private const CONFIG_FILE = __DIR__ . '/../config/event-booking.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG_FILE, 'event-booking');
        // Bound here, not in boot(), so a host provider rebinding a port in its own register() wins.
        $this->configureContractToConcrete();
    }

    public function boot(): void
    {
        $this->publishes([self::CONFIG_FILE => config_path('event-booking.php')], 'event-booking-config');
        $this->configureMigration();
        $this->configurePolicies();
        $this->configureCommands();
    }

    private function configureContractToConcrete(): void
    {
        $this->app->bind(EventGateway::class, EloquentEventGateway::class);
        $this->app->bind(BookingGateway::class, EloquentBookingGateway::class);
        $this->app->bind(PaymentGateway::class, EloquentPaymentGateway::class);
        $this->app->bind(RefundGateway::class, EloquentRefundGateway::class);
        $this->app->bind(IdentityGenerator::class, UuidIdentityGenerator::class);
        $this->app->bind(function (): PaymentProvider {
            $provider = $this->app->make(config()->string('event-booking.payment_provider'));

            if (! $provider instanceof PaymentProvider) {
                throw new UnexpectedValueException(sprintf('event-booking.payment_provider must name a class implementing %s.', PaymentProvider::class));
            }

            return $provider;
        });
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
        $this->app->bind(EventMustBeCreatable::class, CreateEventAction::class);
        $this->app->bind(EventMustBeUpdatable::class, UpdateEventAction::class);
        $this->app->bind(EventMustBePublishable::class, PublishEventAction::class);
        $this->app->bind(EventMustBeClosable::class, CloseEventAction::class);
        $this->app->bind(EventMustBeFinishable::class, FinishEventAction::class);
        $this->app->bind(DueEventsMustFinish::class, FinishDueEventsAction::class);
        $this->app->bind(EventMustBeBookable::class, BookEventAction::class);
        $this->app->bind(BookingMustBeCancellable::class, CancelBookingAction::class);
        $this->app->bind(PendingBookingsMustExpire::class, ExpirePendingBookingsAction::class);
        $this->app->bind(DepositPaymentMustBeStartable::class, StartDepositPaymentAction::class);
        $this->app->bind(PaymentMustBeConfirmed::class, ConfirmPaymentAction::class);
        $this->app->bind(PaymentMustBeFailed::class, FailPaymentAction::class);
        $this->app->bind(StalePaymentsMustBeAbandoned::class, AbandonStalePaymentsAction::class);
        $this->app->bind(RefundMustBeConfirmed::class, ConfirmRefundAction::class);
        $this->app->bind(RefundMustBeFailed::class, FailRefundAction::class);
        $this->app->bind(RefundMustBeRetried::class, RetryRefundAction::class);
        $this->app->bind(UnsentRefundsMustBeRequested::class, RequestUnsentRefundsAction::class);
        $this->app->bind(UserMustBeForgotten::class, ForgetUserAction::class);
        $this->app->bind(UserDataMustBeExported::class, ExportUserDataAction::class);
        $this->app->bind(PaymentRecordsMustBePurged::class, PurgePaymentRecordsAction::class);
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
