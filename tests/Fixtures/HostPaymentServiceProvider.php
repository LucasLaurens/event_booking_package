<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;

/**
 * A host replacing a package port the way Laravel documents it: in its own register().
 */
final class HostPaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentProvider::class, fn (): PaymentProvider => new InMemoryPaymentProvider(fake()->word(), new PaymentHandle()));
    }
}
