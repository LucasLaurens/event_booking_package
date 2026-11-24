<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\DomainEvents;

/**
 * An event was cancelled before its date.
 */
final readonly class EventClosed implements DomainEvent
{
    public function __construct(
        public int $eventId,
    ) {
    }
}
