<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Console;

use Throwable;
use Illuminate\Console\Command;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\DueEventsMustFinish;
use LucasLaurens\EventBooking\Application\UseCases\Booking\PendingBookingsMustExpire;
use LucasLaurens\EventBooking\Application\UseCases\Payment\{StalePaymentsMustBeAbandoned, UnsentRefundsMustBeRequested};

/**
 * Schedule it in the host (hourly is enough): it catches up on every run it missed and changes nothing twice.
 */
final class SweepCommand extends Command
{
    protected $signature = 'event-booking:sweep';

    protected $description = 'Expire unpaid pending bookings, finish the events whose day is over, abandon the payments no booking waits for and request the refunds not sent yet.';

    /**
     * Ordered so each step sees what the previous one changed: the bookings expired or finished
     * leave their pending payments to abandon.
     *
     * @throws Throwable
     */
    public function handle(
        PendingBookingsMustExpire $expirePendingBookings,
        DueEventsMustFinish $finishDueEvents,
        StalePaymentsMustBeAbandoned $abandonStalePayments,
        UnsentRefundsMustBeRequested $requestUnsentRefunds,
    ): int {
        $system = new SystemActor();
        $expiredCount = $expirePendingBookings->handle($system);
        $finishedCount = $finishDueEvents->handle($system);
        $abandonedCount = $abandonStalePayments->handle($system);
        $requestedCount = $requestUnsentRefunds->handle($system);

        $this->info(sprintf(
            '%d pending booking(s) expired, %d event(s) finished, %d payment(s) abandoned, %d refund(s) requested.',
            $expiredCount,
            $finishedCount,
            $abandonedCount,
            $requestedCount,
        ));

        return self::SUCCESS;
    }
}
