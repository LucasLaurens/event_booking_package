<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Console;

use Throwable;
use Illuminate\Console\Command;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\DueEventsMustFinish;
use LucasLaurens\EventBooking\Application\UseCases\Booking\PendingBookingsMustExpire;

/**
 * Schedule it in the host (hourly is enough): it catches up on every run it missed and changes nothing twice.
 */
final class SweepCommand extends Command
{
    protected $signature = 'event-booking:sweep';

    protected $description = 'Expire unpaid pending bookings and finish the events whose day is over.';

    /** @throws Throwable */
    public function handle(PendingBookingsMustExpire $expirePendingBookings, DueEventsMustFinish $finishDueEvents): int
    {
        $system = new SystemActor();
        $expiredCount = $expirePendingBookings->handle($system);
        $finishedCount = $finishDueEvents->handle($system);

        $this->info(sprintf('%d pending booking(s) expired, %d event(s) finished.', $expiredCount, $finishedCount));

        return self::SUCCESS;
    }
}
