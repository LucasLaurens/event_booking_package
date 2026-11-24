<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Console;

use Throwable;
use Illuminate\Console\Command;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, EventGateway};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventMustBeFinishable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\PendingBookingsMustExpire;

/**
 * Schedule it in the host (hourly is enough): it catches up on every run it missed and changes nothing twice.
 */
final class SweepCommand extends Command
{
    protected $signature = 'event-booking:sweep';

    protected $description = 'Expire unpaid pending bookings and finish the events whose day is over.';

    /** @throws Throwable */
    public function handle(PendingBookingsMustExpire $expirePendingBookings, EventMustBeFinishable $finishEvent, EventGateway $eventGateway, Clock $clock): int
    {
        $system = new SystemActor();
        $expiredCount = $expirePendingBookings->handle($system);

        $dueEventIds = $eventGateway->findPublishedEventIdsScheduledBefore($clock->now()->setTime(0, 0));

        foreach ($dueEventIds as $eventId) {
            $finishEvent->handle($system, $eventId);
        }

        $this->info(sprintf('%d pending booking(s) expired, %d event(s) finished.', $expiredCount, count($dueEventIds)));

        return self::SUCCESS;
    }
}
