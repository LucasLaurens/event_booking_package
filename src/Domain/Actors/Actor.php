<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Actors;

/**
 * Whoever performs an action: a user of the host application or the host itself.
 */
interface Actor
{
    public function isUser(int $userId): bool;

    public function isSystem(): bool;
}
