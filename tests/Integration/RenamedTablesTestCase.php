<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Integration;

use Illuminate\Foundation\Application;
use LucasLaurens\EventBooking\Tests\TestCase;

/**
 * A host that renamed the package tables before migrating, because it already had an `events` table.
 */
abstract class RenamedTablesTestCase extends TestCase
{
    public const EVENTS_TABLE = 'gatherings';

    public const BOOKINGS_TABLE = 'reservations';

    public const PAYMENTS_TABLE = 'settlements';

    public const REFUNDS_TABLE = 'reimbursements';

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('event-booking.table_names.events', self::EVENTS_TABLE);
        $app['config']->set('event-booking.table_names.bookings', self::BOOKINGS_TABLE);
        $app['config']->set('event-booking.table_names.payments', self::PAYMENTS_TABLE);
        $app['config']->set('event-booking.table_names.refunds', self::REFUNDS_TABLE);
    }
}
