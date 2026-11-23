<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Actors;

/**
 * The host itself, acting without a user: scheduled work, confirmed payments.
 */
final readonly class SystemActor implements Actor
{
    public function isUser(?int $userId): bool
    {
        return false;
    }

    public function isSystem(): bool
    {
        return true;
    }
}
