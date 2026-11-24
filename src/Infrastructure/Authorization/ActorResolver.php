<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;

final readonly class ActorResolver
{
    public static function resolveFrom(Authenticatable $user): UserActor
    {
        /** @var int|string $identifier */
        $identifier = $user->getAuthIdentifier();

        return UserActor::ofUser((int) $identifier);
    }
}
