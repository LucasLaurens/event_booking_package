<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Authorization\EventPolicy;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

/**
 * A host rule on top of the package's: an event needs a location before it is published.
 * Not readonly on purpose: PHP would refuse it if the parent were readonly.
 */
final class HostEventPolicy extends EventPolicy
{
    public function publish(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return '' !== $event->location && parent::publish($user, $event);
    }
}
