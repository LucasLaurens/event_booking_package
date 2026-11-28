<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Exceptions\UnsupportedUserIdentifier;

final readonly class ActorResolver
{
    private const DIGITS_ONLY = '/\A\d+\z/';

    /** @throws UnsupportedUserIdentifier */
    public static function resolveFrom(Authenticatable $user): UserActor
    {
        $identifier = $user->getAuthIdentifier();

        if (is_int($identifier)) {
            return UserActor::ofUser($identifier);
        }

        // Some drivers hand integer keys back as strings; a cast of anything else would read another user ("12ab" as 12).
        if (is_string($identifier) && 1 === preg_match(self::DIGITS_ONLY, $identifier)) {
            return UserActor::ofUser((int) $identifier);
        }

        throw UnsupportedUserIdentifier::ofType(get_debug_type($identifier));
    }
}
