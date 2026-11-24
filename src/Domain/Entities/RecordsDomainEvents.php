<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use LucasLaurens\EventBooking\Domain\DomainEvents\DomainEvent;

/**
 * An entity remembers what happened to it; the use case announces it once the change is saved.
 */
trait RecordsDomainEvents
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    /**
     * Hands over what happened since the last call and forgets it, so nothing is announced twice.
     *
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    private function recordEvent(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
