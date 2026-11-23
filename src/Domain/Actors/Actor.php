<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Actors;

/**
 * Whoever performs an action: a user of the host application or the host itself.
 */
interface Actor
{
    /**
     * A forgotten user (null) is nobody.
     */
    public function isUser(?int $userId): bool;

    public function isSystem(): bool;
}
