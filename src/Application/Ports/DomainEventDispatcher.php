<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use LucasLaurens\EventBooking\Domain\DomainEvents\DomainEvent;

/**
 * @internal
 */
interface DomainEventDispatcher
{
    public function dispatch(DomainEvent ...$events): void;
}
