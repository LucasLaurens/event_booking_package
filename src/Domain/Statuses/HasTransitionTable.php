<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Statuses;

/**
 * Shared by the status enums: each declares where it may go, this trait answers from that table.
 */
trait HasTransitionTable
{
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->listAllowedTargets(), true);
    }

    /**
     * A final status allows no move any more.
     */
    public function isFinal(): bool
    {
        return [] === $this->listAllowedTargets();
    }

    /**
     * @return list<self>
     */
    abstract private function listAllowedTargets(): array;

    /**
     * @return list<string>
     */
    public static function listValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
