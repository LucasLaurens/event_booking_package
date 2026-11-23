<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Actors;

/**
 * A user of the host application acting through it.
 */
final readonly class UserActor implements Actor
{
    private function __construct(
        public int $userId,
    ) {
    }

    public function isUser(?int $userId): bool
    {
        return $this->userId === $userId;
    }

    public function isSystem(): bool
    {
        return false;
    }

    public static function ofUser(int $userId): self
    {
        return new self($userId);
    }
}
