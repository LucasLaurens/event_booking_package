<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Statuses;

enum PaymentStatus: string
{
    use HasTransitionTable;

    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /**
     * A failure is accepted as reported, yet money that arrives afterwards still counts.
     *
     * @return list<self>
     */
    private function listAllowedTargets(): array
    {
        return match ($this) {
            self::Pending => [self::Succeeded, self::Failed],
            self::Failed => [self::Succeeded],
            self::Succeeded => [],
        };
    }
}
