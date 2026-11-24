<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Events;

use Illuminate\Contracts\Events\Dispatcher;
use LucasLaurens\EventBooking\Domain\DomainEvents\DomainEvent;
use LucasLaurens\EventBooking\Application\Ports\DomainEventDispatcher;

final readonly class LaravelDomainEventDispatcher implements DomainEventDispatcher
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {
    }

    public function dispatch(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
