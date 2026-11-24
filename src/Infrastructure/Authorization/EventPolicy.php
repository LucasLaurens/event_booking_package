<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\EventMapper;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;

/**
 * Answers the host's `@can` / Gate questions with the very rules the actions enforce.
 */
final readonly class EventPolicy
{
    public function __construct(
        private EventMapper $mapper,
    ) {
    }

    public function view(Authenticatable $user, Event $event): bool
    {
        return $this->mapper->toEntity($event)->isVisibleTo(ActorResolver::resolveFrom($user));
    }

    public function update(Authenticatable $user, Event $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function publish(Authenticatable $user, Event $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function close(Authenticatable $user, Event $event): bool
    {
        return $this->isOwner($user, $event);
    }

    public function book(Authenticatable $user, Event $event): bool
    {
        return $this->mapper->toEntity($event)->canBeBookedBy(ActorResolver::resolveFrom($user));
    }

    private function isOwner(Authenticatable $user, Event $event): bool
    {
        return $this->mapper->toEntity($event)->isOwnedBy(ActorResolver::resolveFrom($user));
    }
}
