<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Statuses;

enum BookingStatus: string
{
    use HasTransitionTable;

    case Pending = 'pending';
    case Active = 'active';
    case Done = 'done';
    case Cancelled = 'cancelled';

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
     * Pending and active bookings still hold a spot.
     *
     * @return list<self>
     */
    public static function listOpen(): array
    {
        return [self::Pending, self::Active];
    }
}
