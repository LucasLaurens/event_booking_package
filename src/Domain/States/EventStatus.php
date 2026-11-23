<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Done = 'done';
    case Closed = 'closed';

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
            self::Draft => [self::Published],
            self::Published => [self::Done, self::Closed],
            self::Done, self::Closed => [],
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
