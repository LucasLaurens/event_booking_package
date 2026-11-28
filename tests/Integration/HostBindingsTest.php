<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Tests\Fixtures\InMemoryPaymentProvider;
use LucasLaurens\EventBooking\Tests\Integration\HostBindingsTestCase;

uses(HostBindingsTestCase::class);

it('keeps the port binding a host makes in its own register', function (): void {
    // Arrange
    $container = app();

    // Act
    $provider = $container->make(PaymentProvider::class);

    // Assert
    expect($provider)->toBeInstanceOf(InMemoryPaymentProvider::class);
});
