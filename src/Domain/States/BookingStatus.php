<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->listAllowedTargets(), true);
    }

    /**
     * @return list<self>
     */
    private function listAllowedTargets(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Cancelled],
            self::Active => [self::Done, self::Cancelled],
            self::Done, self::Cancelled => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function listValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
