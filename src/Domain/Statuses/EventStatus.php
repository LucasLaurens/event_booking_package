<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Statuses;

enum EventStatus: string
{
    use HasTransitionTable;

    case Draft = 'draft';
    case Published = 'published';
    case Done = 'done';
    case Closed = 'closed';

    /**
     * @return list<self>
     */
    private function listAllowedTargets(): array
    {
        return match ($this) {
            self::Draft => [self::Published],
            self::Published => [self::Done, self::Closed],
            self::Done, self::Closed => [],
        };
    }
}
