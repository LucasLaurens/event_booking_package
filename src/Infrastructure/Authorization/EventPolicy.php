<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\Ports\EventGateway;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

/**
 * Answers the host's `@can` / Gate questions with the very rules the actions enforce, about an event
 * response (what actions and queries return) or a record.
 */
final readonly class EventPolicy
{
    public function __construct(
        private EventGateway $eventGateway,
    ) {
    }

    public function view(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->findEvent($event)->isVisibleTo(ActorResolver::resolveFrom($user));
    }

    public function update(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function publish(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function close(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function book(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->findEvent($event)->canBeBookedBy(ActorResolver::resolveFrom($user));
    }

    private function isOwner(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return $this->findEvent($event)->isOwnedBy(ActorResolver::resolveFrom($user));
    }

    private function findEvent(EventRecord|EventResponse $event): Event
    {
        return $this->eventGateway->find($event->id);
    }
}
