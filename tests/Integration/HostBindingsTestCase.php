<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Integration;

use Illuminate\Foundation\Application;
use LucasLaurens\EventBooking\Tests\TestCase;
use LucasLaurens\EventBooking\Tests\Fixtures\HostPaymentServiceProvider;

/**
 * A host whose own provider, registered after the package, rebinds a port.
 */
abstract class HostBindingsTestCase extends TestCase
{
    /**
     * @param Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), HostPaymentServiceProvider::class];
    }
}
